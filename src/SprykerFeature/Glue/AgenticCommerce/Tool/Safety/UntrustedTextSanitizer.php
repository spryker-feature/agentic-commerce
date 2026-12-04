<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Glue\AgenticCommerce\Tool\Safety;

class UntrustedTextSanitizer implements UntrustedTextSanitizerInterface
{
    public const int MAX_LENGTH = 2000;

    protected const string PATTERN_ACTIVE_ELEMENT = '#<(script|style)\b[^>]*>.*?(</\1\s*>|$)#is';

    protected const string PATTERN_NON_WHITESPACE_CONTROL_CHARACTER = '/(?!\s)[\p{Cc}\p{Cf}\p{Co}\p{Cn}]/u';

    protected const string PATTERN_WHITESPACE_RUN = '/\s+/u';

    protected const string REPLACEMENT_SPACE = ' ';

    protected const string ENCODING = 'UTF-8';

    public function sanitize(string $text): string
    {
        $text = mb_scrub($text, static::ENCODING);
        $text = (string)preg_replace(static::PATTERN_ACTIVE_ELEMENT, static::REPLACEMENT_SPACE, $text);
        $text = strip_tags($text);
        $text = (string)preg_replace(static::PATTERN_NON_WHITESPACE_CONTROL_CHARACTER, '', $text);
        $text = trim((string)preg_replace(static::PATTERN_WHITESPACE_RUN, static::REPLACEMENT_SPACE, $text));

        return mb_substr($text, 0, static::MAX_LENGTH, static::ENCODING);
    }
}
