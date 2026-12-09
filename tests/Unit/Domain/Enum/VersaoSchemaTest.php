<?php

declare(strict_types=1);

namespace MarcelaBeh\EmissorNfseNacional\Tests\Unit\Domain\Enum;

use MarcelaBeh\EmissorNfseNacional\Domain\Enum\VersaoSchema;
use PHPUnit\Framework\TestCase;

final class VersaoSchemaTest extends TestCase
{
    public function test_so_a_versao_1_02_do_xsd(): void
    {
        // TVerNFSe do XSD v1.02 só admite 1.02.
        $this->assertSame(['1.02'], VersaoSchema::valores());
    }
}
