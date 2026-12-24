<?php

namespace EolasChatbot\WorkflowSdk;

defined('ABSPATH') || exit;

/** Eolas didn't answer, or a run didn't finish, in the time you gave it. */
class TimeoutException extends EolasException
{
}
