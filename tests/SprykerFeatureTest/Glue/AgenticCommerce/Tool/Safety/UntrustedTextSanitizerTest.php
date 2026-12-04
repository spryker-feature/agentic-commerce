<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeatureTest\Glue\AgenticCommerce\Tool\Safety;

use Codeception\Test\Unit;
use SprykerFeature\Glue\AgenticCommerce\Tool\Safety\UntrustedTextSanitizer;

/**
 * Auto-generated group annotations
 *
 * @group SprykerFeatureTest
 * @group Glue
 * @group AgenticCommerce
 * @group Tool
 * @group Safety
 * @group UntrustedTextSanitizerTest
 * Add your own group annotations below this line
 */
class UntrustedTextSanitizerTest extends Unit
{
    public function testGivenAScriptElementWhenSanitizingThenTheElementAndItsContentAreRemoved(): void
    {
        // Arrange
        $sanitizer = new UntrustedTextSanitizer();

        // Act
        $sanitizedText = $sanitizer->sanitize('Chair <script>alert(1)</script><b>Oak</b>');

        // Assert
        $this->assertSame('Chair Oak', $sanitizedText);
    }

    public function testGivenControlCharactersWhenSanitizingThenTheyAreRemovedAndWhitespaceIsCollapsed(): void
    {
        // Arrange
        $sanitizer = new UntrustedTextSanitizer();

        // Act
        $sanitizedText = $sanitizer->sanitize("  Red\u{0000}wood \n\t  table\u{0007}  ");

        // Assert
        $this->assertSame('Redwood table', $sanitizedText);
    }

    public function testGivenATextOverTheLimitWhenSanitizingThenItIsCutToTheLimit(): void
    {
        // Arrange
        $sanitizer = new UntrustedTextSanitizer();

        // Act
        $sanitizedText = $sanitizer->sanitize(str_repeat('ä', UntrustedTextSanitizer::MAX_LENGTH + 10));

        // Assert
        $this->assertSame(UntrustedTextSanitizer::MAX_LENGTH, mb_strlen($sanitizedText));
    }

    public function testGivenInvalidUtf8WhenSanitizingThenAValidStringIsReturned(): void
    {
        // Arrange
        $sanitizer = new UntrustedTextSanitizer();

        // Act
        $sanitizedText = $sanitizer->sanitize("Lamp \xC3\x28 shade");

        // Assert
        $this->assertTrue(mb_check_encoding($sanitizedText, 'UTF-8'));
        $this->assertStringStartsWith('Lamp', $sanitizedText);
    }

    public function testGivenFormatAndTagCharactersWhenSanitizingThenTheyAreRemoved(): void
    {
        // Arrange
        $sanitizer = new UntrustedTextSanitizer();
        $text = "Lamp\u{E0049}\u{202E}\u{200B}\u{E000}shade";

        // Act
        $sanitizedText = $sanitizer->sanitize($text);

        // Assert
        $this->assertSame('Lampshade', $sanitizedText);
    }
}
