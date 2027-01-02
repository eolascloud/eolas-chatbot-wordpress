<?php
/**
 * Runs one chat turn on the Eolas Cloud "WordPress Chatbot" workflow, with the Eolas Cloud workflow SDK
 * for PHP (includes/vendor/eolas-workflow-sdk).
 *
 * WordPress is the only client of the workflow's Workflow SDK:
 * the private key never leaves the server, and every run is started and
 * followed here, so a visitor only ever receives the events of their own turn.
 *
 * @package Eolas_Chatbot
 */

use EolasChatbot\WorkflowSdk\Client as Eolas_Workflow_Client;
use EolasChatbot\WorkflowSdk\EolasException;
use EolasChatbot\WorkflowSdk\TimeoutException;

defined( 'ABSPATH' ) || exit;

// Messages of exceptions are plain text, not HTML: they are sent as JSON or logged, and escaped
// where they are shown. Escaping them here too would show visitors "can&#039;t".
// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped

/** A failure whose message is written for visitors. Everything else is for the site owner's log only. */
class Eolas_Chatbot_Visitor_Exception extends Exception {}

class Eolas_Chatbot_Client {

	/** Node keys of the bundled workflow. */
	const REPLY_NODE  = 'reply';
	const LISTEN_NODE = 'listen';
	/** The Human Input inside the workflow's search_site function; WordPress answers it. */
	const SEARCH_NODE = 'site_search';
	/** Deletes old conversations. */
	const CLEANUP_NODE = 'cleanup';

	/** Where what this workflow supports is cached (new keys mean a new workflow). */
	private function support_key() {
		return 'eolas_chatbot_support_' . md5( $this->settings['workflow_url'] . '|' . $this->settings['public_key'] );
	}

	/**
	 * Remember what the connected workflow supports, for requests that don't connect (live calls):
	 * site search, and tokens for one sealed run.
	 */
	private function remember_support( Eolas_Workflow_Client $eolas ) {
		$value = array(
			'search' => $eolas->hasInput( 'site_search' ),
			'once'   => in_array( 'once', $eolas->info['tokenScopes'], true ),
		);
		if ( get_transient( $this->support_key() ) !== $value ) {
			// Without "once" there are no live calls: look again soon, in case Eolas Cloud was updated.
			set_transient( $this->support_key(), $value, $value['once'] ? DAY_IN_SECONDS : 5 * MINUTE_IN_SECONDS );
		}
	}

	/**
	 * What the workflow supports: the remembered answer, or a quick connection to ask.
	 *
	 * @return array{search:bool, once:bool}|null Null when Eolas Cloud can't be reached.
	 */
	public function support() {
		$known = get_transient( $this->support_key() );
		if ( false === $known ) {
			try {
				$this->test();
				$known = get_transient( $this->support_key() );
			} catch ( Exception $e ) {
				self::log( $e->getMessage() );
				// Every call would wait for the same failure, holding a PHP process each time.
				set_transient( $this->support_key(), 'unreachable', 30 );
			}
		}
		return is_array( $known ) ? $known : null;
	}

	/** @var array Plugin settings. */
	private $settings;

	public function __construct( array $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Split the configured workflow URL into a WebSocket base and public key.
	 *
	 * Accepts the URL from the workflow's Connect dialog (ws(s)://host/api/wf-external/<key>)
	 * or just the server address (https://api.eolas.cloud).
	 *
	 * @return array{base:string, url_key:string}
	 */
	public static function parse_workflow_url( $url ) {
		$parsed = Eolas_Workflow_Client::parseUrl( (string) $url );
		return array(
			'base'    => $parsed['baseUrl'],
			'url_key' => $parsed['publicToken'],
		);
	}

	/** Whether the three required settings are present. */
	public function is_configured() {
		$parsed = self::parse_workflow_url( $this->settings['workflow_url'] );
		return $parsed['base'] && '' !== trim( $this->settings['public_key'] ) && '' !== trim( $this->settings['private_key'] );
	}

	/** The SDK's client with this site's settings, not connected yet. */
	private function eolas( $timeout = 10 ) {
		$home = wp_parse_url( home_url() );
		return new Eolas_Workflow_Client(
			array(
				'url'         => trim( $this->settings['workflow_url'] ),
				'publicToken' => trim( $this->settings['public_key'] ),
				'secret'      => trim( $this->settings['private_key'] ),
				'timeout'     => $timeout,
				'verifySsl'   => ! empty( $this->settings['verify_ssl'] ),
				'origin'      => $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' ),
				'userAgent'   => 'Eolas-Chatbot-WordPress/' . EOLAS_CHATBOT_VERSION,
			)
		);
	}

	/**
	 * Where a visitor's browser connects for a live call, with a one-time token that can start
	 * this call and nothing else. The private key stays here, and the inputs (the assistant's
	 * instructions among them) are sealed: only Eolas Cloud can open them. The browser uses this with
	 * the JavaScript SDK (assets/vendor/eolas-workflow-sdk.js).
	 *
	 * @return array{url:string, token:string, inputs:array}
	 * @throws Exception When this server can't encrypt.
	 */
	public function browser_session( array $inputs ) {
		return $this->eolas()->visitorAccess( $inputs );
	}

	/**
	 * Connect to the workflow.
	 *
	 * @return Eolas_Workflow_Client
	 * @throws Exception With a message fit for the site owner.
	 */
	private function open( $timeout = 10 ) {
		$parsed = self::parse_workflow_url( $this->settings['workflow_url'] );
		if ( ! $parsed['base'] ) {
			throw new Exception( __( 'The workflow URL is not valid.', 'eolas-cloud-chatbot' ) );
		}
		if ( $parsed['url_key'] && trim( $this->settings['public_key'] ) !== $parsed['url_key'] ) {
			throw new Exception( __( 'The public key does not match the key in the workflow URL.', 'eolas-cloud-chatbot' ) );
		}
		$eolas = $this->eolas( $timeout );
		try {
			$eolas->connect();
		} catch ( EolasException $e ) {
			$messages = array(
				401 => __( 'Eolas Cloud refused the private key (401). Copy the Secret Key again from the workflow\'s Connect node.', 'eolas-cloud-chatbot' ),
				403 => __( 'Eolas Cloud refused the connection (403): this site or server is not on the Connect node\'s whitelist.', 'eolas-cloud-chatbot' ),
				404 => __( 'Eolas Cloud does not know this public key (404). Generate keys on the Connect node and copy them again.', 'eolas-cloud-chatbot' ),
			);
			throw new Exception( isset( $messages[ $e->httpStatus ] ) ? $messages[ $e->httpStatus ] : $e->getMessage() ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName
		}
		return $eolas;
	}

	/**
	 * Check the connection settings. Used by the "Test connection" button.
	 *
	 * @return array{title:string, workflow_id:int, chatbot:bool, missing:array}
	 */
	public function test() {
		$eolas = $this->open();
		$eolas->close();
		$this->remember_support( $eolas );
		$info    = $eolas->info;
		$keys    = array_column( $info['inputSchema'], 'key' );
		$missing = array_values( array_diff( array( 'message', 'mode', 'session_id', 'speak' ), $keys ) );
		return array(
			'title'       => $info['title'],
			'workflow_id' => $info['workflowId'],
			'chatbot'     => empty( $missing ),
			'missing'     => $missing,
			'search'      => in_array( 'site_search', $keys, true ),
			'cleanup'     => in_array( 'cleanup', $keys, true ),
		);
	}

	/**
	 * Delete the conversations in Eolas Cloud that nobody has touched for $days days.
	 * The run goes straight to the workflow's "Delete old chats" step; no AI is used.
	 *
	 * @return int How many were deleted.
	 * @throws Exception With a message fit for the site owner.
	 */
	public function clean_up( $days ) {
		$eolas = $this->open( 15 );
		try {
			if ( ! $eolas->hasInput( 'cleanup' ) ) {
				// An older workflow would answer this run as if it were a visitor's message.
				throw new Exception( __( 'This version of the workflow can\'t do it. In Eolas Cloud, press New workflow, choose WordPress Chatbot and use its keys.', 'eolas-cloud-chatbot' ) );
			}
			$result = $eolas->runAndWait(
				array(
					'cleanup'        => 'true',
					'retention_days' => (string) (int) $days,
				),
				60
			);
		} catch ( TimeoutException $e ) {
			throw new Exception( __( 'Eolas Cloud took too long to answer.', 'eolas-cloud-chatbot' ) );
		} finally {
			$eolas->close();
		}
		if ( ! preg_match( '/\d+/', isset( $result->outputs[ self::CLEANUP_NODE ] ) ? $result->outputs[ self::CLEANUP_NODE ] : '', $match ) ) {
			throw new Exception( (string) $result->error );
		}
		return (int) $match[0];
	}

	/**
	 * Run one turn and report progress through $emit.
	 *
	 * Events passed to $emit( array ): {type:"start"}, {type:"transcript", text},
	 * {type:"delta", text}, {type:"reply", text}, {type:"voice", mime, data (base64 WAV)},
	 * and {type:"audio", pcm, rate, format, seq} for TTS nodes that stream instead of
	 * saving. The final reply is also returned.
	 *
	 * While the run waits on the search_site function's Human Input, $search( query )
	 * returns the text that answers it, and {type:"searching"} is emitted.
	 *
	 * @param array|callable $inputs Workflow inputs (strings), or a function that gets
	 *                               whether the workflow has site search and returns them.
	 * @param array|null     $audio  ['data' => base64, 'mime' => string] for voice turns.
	 * @param callable       $emit   Receives each event.
	 * @param callable|null  $search Answers site searches: fn( string $query ): string.
	 * @return string The reply.
	 * @throws Eolas_Chatbot_Visitor_Exception On a failure visitors can be told about.
	 * @throws Exception On any other failure: log it, don't show it.
	 */
	public function run_turn( $inputs, $audio, callable $emit, $search = null ) {
		$timeout  = max( 15, min( 300, (int) $this->settings['timeout'] ) );
		$deadline = microtime( true ) + $timeout;
		$eolas    = $this->open( min( 15, $timeout ) );
		$this->remember_support( $eolas );
		if ( is_callable( $inputs ) ) {
			$inputs = call_user_func( $inputs, $eolas->hasInput( 'site_search' ) );
		}

		$reply      = '';
		$streamed   = '';
		$failure    = '';
		$audio_sent = false;
		$voice_sent = false;
		$give_reply = function ( $text ) use ( &$reply, $emit ) {
			$reply = $text;
			$emit(
				array(
					'type' => 'reply',
					'text' => $text,
				)
			);
		};

		try {
			try {
				$run = $eolas->run( $inputs );
			} catch ( EolasException $e ) {
				self::log( 'Workflow error: ' . $e->getMessage() );
				throw new Eolas_Chatbot_Visitor_Exception( __( 'The assistant could not start. Please try again later.', 'eolas-cloud-chatbot' ) );
			}
			$emit( array( 'type' => 'start' ) );

			$run->on(
				'error',
				function ( $error ) {
					self::log( 'Workflow error: ' . $error['message'] );
					if ( false !== stripos( $error['message'], 'stt' ) ) {
						throw new Eolas_Chatbot_Visitor_Exception( __( 'The assistant could not understand the recording. Please try again.', 'eolas-cloud-chatbot' ) );
					}
				}
			);
			// The assistant called search_site: answer its Human Input with the site search.
			$run->on(
				'input',
				function ( $input ) use ( $run, $emit, $search ) {
					if ( self::SEARCH_NODE !== $input['nodeKey'] ) {
						return;
					}
					// Without the query: it is the assistant's own words, not the visitor's.
					$emit( array( 'type' => 'searching' ) );
					$results = $search ? (string) call_user_func( $search, trim( $input['message'] ) ) : '';
					$run->resume( self::SEARCH_NODE, array( 'input' => '' !== $results ? $results : __( 'Site search is not available.', 'eolas-cloud-chatbot' ) ) );
				}
			);
			$run->on(
				'stt',
				function ( $step ) use ( $run, $audio, &$audio_sent ) {
					if ( $audio_sent ) {
						return;
					}
					if ( ! $audio ) {
						throw new Eolas_Chatbot_Visitor_Exception( __( 'The assistant expected a voice message.', 'eolas-cloud-chatbot' ) );
					}
					$audio_sent = true;
					$run->sendSttAudio( $step['nodeKey'], base64_decode( $audio['data'] ), $audio['mime'] ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
				}
			);
			$run->on(
				'sttResult',
				function ( $result ) use ( $emit ) {
					$emit(
						array(
							'type' => 'transcript',
							'text' => $result['text'],
						)
					);
				}
			);
			$run->on(
				'text',
				function ( $text ) use ( $emit, &$streamed ) {
					if ( self::REPLY_NODE === $text['nodeKey'] && '' !== $text['delta'] ) {
						$streamed .= $text['delta'];
						$emit(
							array(
								'type' => 'delta',
								'text' => $text['delta'],
							)
						);
					}
				}
			);
			$run->on(
				'node',
				function ( $node ) use ( &$reply, &$streamed, &$failure, $give_reply ) {
					if ( 'completed' === $node['status'] && self::REPLY_NODE === $node['key'] && '' === $reply ) {
						// The output may be shortened here; the run's result has the full text.
						$give_reply( $streamed ? $streamed : $node['output'] );
					} elseif ( 'failed' === $node['status'] && in_array( $node['key'], array( 'prepare', self::LISTEN_NODE, self::REPLY_NODE ), true ) ) {
						$failure = $node['error'];
					}
				}
			);
			$run->on(
				'audio',
				function ( $piece ) use ( $emit ) {
					$emit(
						array(
							'type'   => 'audio',
							'pcm'    => $piece['base64'],
							'rate'   => $piece['sampleRate'],
							'format' => $piece['format'],
							'seq'    => $piece['seq'],
						)
					);
				}
			);
			// For workflows that send the voice reply as one file.
			$run->on(
				'file',
				function ( $file ) use ( $emit, &$voice_sent ) {
					if ( ! $voice_sent && '' !== $file['base64'] && 0 === strpos( $file['mimeType'], 'audio/' ) ) {
						$voice_sent = true;
						$emit(
							array(
								'type' => 'voice',
								'mime' => $file['mimeType'],
								'data' => $file['base64'],
							)
						);
					}
				}
			);

			try {
				$result = $run->wait( max( 1, $deadline - microtime( true ) ) );
			} catch ( TimeoutException $e ) {
				$run->cancel();
				throw new Eolas_Chatbot_Visitor_Exception( __( 'The assistant took too long to answer. Please try again.', 'eolas-cloud-chatbot' ) );
			}
		} finally {
			$eolas->close();
		}

		$full = isset( $result->outputs[ self::REPLY_NODE ] ) ? $result->outputs[ self::REPLY_NODE ] : '';
		if ( '' !== trim( $full ) && $full !== $reply ) {
			$give_reply( $full );
		}
		if ( '' !== trim( $reply ) ) {
			return $reply;
		}
		$detail = $failure ? $failure : ( $result->error ? $result->error : $result->status );
		self::log( 'Run ' . $result->runId . ' ended without a reply: ' . $detail ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName
		if ( false !== stripos( $detail, 'No speech' ) ) {
			throw new Eolas_Chatbot_Visitor_Exception( __( 'I couldn\'t hear anything in that recording. Please try again.', 'eolas-cloud-chatbot' ) );
		}
		throw new Eolas_Chatbot_Visitor_Exception( __( 'Sorry, the assistant could not answer right now. Please try again.', 'eolas-cloud-chatbot' ) );
	}

	/** Log to the PHP error log when WP_DEBUG is on. */
	public static function log( $text ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( '[Eolas Cloud Chatbot] ' . $text ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
	}
}
