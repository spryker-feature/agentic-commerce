<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Business\CartHandoff;

class CartHandoffTokenHasher implements CartHandoffTokenHasherInterface
{
    protected const string HASH_ALGORITHM = 'sha256';

    public function hash(string $token): string
    {
        return hash(static::HASH_ALGORITHM, $token);
    }
}
