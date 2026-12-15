<?php

namespace EnvoyMediaGroup\Columna\Tests;

use EnvoyMediaGroup\Columna\FileHelper;
use PHPUnit\Framework\TestCase;

class FileHelperTest extends TestCase {

    protected const TEST_FILE = '/tmp/file_helper_test.txt';

    public function setUp(): void {
        parent::setUp();
        @unlink(self::TEST_FILE);
    }

    public function tearDown(): void {
        @unlink(self::TEST_FILE);
        parent::tearDown();
    }

    public function testCloseAndDeleteFile() {
        file_put_contents(self::TEST_FILE,'1');
        $this->assertFileExists(self::TEST_FILE);
        $File = new \SplFileObject(self::TEST_FILE);
        (new FileHelper())->closeAndDeleteFile($File);
        $this->assertFileDoesNotExist(self::TEST_FILE);
    }

    public function testMoveFilePreservesContentsAcrossChunkBoundaries() {
        $destination = self::TEST_FILE . '.scf';
        $Helper = new FileHelper();
        try {
            // The long column line crosses two 128 KiB boundaries and ends with a short chunk.
            foreach (['', "header\nsmall\x1evalue\n", "header\n" . str_repeat('column,',40000) . "tail\n"] as $contents) {
                foreach ([false,true] as $preserve_original) {
                    foreach ([false,true] as $lock_destination) {
                        file_put_contents(self::TEST_FILE,$contents);
                        file_put_contents($destination,'old destination contents');
                        $Helper->moveFile(self::TEST_FILE,$destination,$lock_destination,$preserve_original);
                        $this->assertSame($contents,file_get_contents($destination));
                        if ($preserve_original) {
                            $this->assertSame($contents,file_get_contents(self::TEST_FILE));
                        } else {
                            $this->assertFileDoesNotExist(self::TEST_FILE);
                        }
                    }
                }
            }
        } finally {
            @unlink($destination);
        }
    }

}
