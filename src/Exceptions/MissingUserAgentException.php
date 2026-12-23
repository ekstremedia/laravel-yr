<?php

namespace Ekstremedia\LaravelYr\Exceptions;

use RuntimeException;

/** Thrown when a service is used before the application has said who it is. */
class MissingUserAgentException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct(
            'Set YR_USER_AGENT to your application\'s name and a way to reach you, such as its website '
            .'or an email address of your own. MET Norway requires it and bans made-up identification: '
            .'https://api.met.no/doc/TermsOfService'
        );
    }
}
