<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerFeature\Zed\AgenticCommerce\Communication;

use Spryker\Zed\Kernel\Communication\AbstractCommunicationFactory;
use SprykerFeature\Zed\AgenticCommerce\Communication\Reader\ZedRequestMetaDataReader;
use SprykerFeature\Zed\AgenticCommerce\Communication\Reader\ZedRequestMetaDataReaderInterface;

/**
 * @method \SprykerFeature\Zed\AgenticCommerce\AgenticCommerceConfig getConfig()
 * @method \SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceRepositoryInterface getRepository()
 * @method \SprykerFeature\Zed\AgenticCommerce\Persistence\AgenticCommerceEntityManagerInterface getEntityManager()
 * @method \SprykerFeature\Zed\AgenticCommerce\Business\AgenticCommerceFacadeInterface getFacade()
 */
class AgenticCommerceCommunicationFactory extends AbstractCommunicationFactory
{
    public function createZedRequestMetaDataReader(): ZedRequestMetaDataReaderInterface
    {
        return new ZedRequestMetaDataReader();
    }
}
