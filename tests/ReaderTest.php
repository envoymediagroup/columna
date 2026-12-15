<?php

namespace EnvoyMediaGroup\Columna\Tests;

use EnvoyMediaGroup\Columna\BundledReader;
use EnvoyMediaGroup\Columna\Constraint;
use Exception;
use EnvoyMediaGroup\Columna\Reader;
use PHPUnit\Framework\TestCase;

/**
 * @covers Reader
 */
class ReaderTest extends TestCase {
    use \ReaderTestTrait;

    protected const FIXTURES_DIR = '/app/tests/fixtures/';

    /**
     * @param Reader|BundledReader $Reader
     * @throws Exception
     * @dataProvider readerProvider
     */
    public function testFileHasDataAndResultHasDataWithAggregationNoMeta($Reader) {
        $expected_response_file = self::FIXTURES_DIR . "clicks--reader_response_with_data_aggregated_no_meta_with_csort.txt";
        $workload_array = $this->getWorkloadArray();
        $workload_array["do_aggregate"] = true;
        $workload_array["do_aggregate_meta"] = false;

        $Reader->runFromWorkload(json_encode($workload_array));
        $response = $Reader->getResponsePayload();

//        //For updating the test files
//        file_put_contents($expected_response_file,$response);
//        print "Saved to:\n$expected_response_file\n";
//        exit;

        $expected_response = $this->getExpectedResponseWithCorrectMsElapsed($response,$expected_response_file);

        $this->assertEquals($expected_response,$response);
    }

    /**
     * @param Reader|BundledReader $Reader
     * @throws Exception
     * @dataProvider readerProvider
     */
    public function testFileHasDataAndResultHasDataWithAggregationAndMeta($Reader) {
        $expected_response_file = self::FIXTURES_DIR . "clicks--reader_response_with_data_aggregated_with_meta.txt";
        $workload_array = $this->getWorkloadArray();
        $workload_array["do_aggregate"] = true;
        $workload_array["do_aggregate_meta"] = true;

        $Reader->runFromWorkload(json_encode($workload_array));
        $response = $Reader->getResponsePayload();

//        //For updating the test files
//        file_put_contents($expected_response_file,$response);
//        print "Saved to:\n$expected_response_file\n";
//        exit;

        $expected_response = $this->getExpectedResponseWithCorrectMsElapsed($response,$expected_response_file);
        $this->assertEquals($expected_response,$response);
    }

    /**
     * @param Reader|BundledReader $Reader
     * @throws Exception
     * @dataProvider readerProvider
     */
    public function testFileHasDataAndResultHasDataWithoutAggregation($Reader) {
        $expected_response_file = self::FIXTURES_DIR . "clicks--reader_response_with_data_not_aggregated_v1_0_7_bundle.txt";
        $workload_array = $this->getWorkloadArray();
        $workload_array["do_aggregate"] = false;
        $workload_array["do_aggregate_meta"] = false;

        $Reader->runFromWorkload(json_encode($workload_array));
        $response = $Reader->getResponsePayload();

//        //For updating the test files
//        file_put_contents($expected_response_file,$response);
//        print "Saved to:\n$expected_response_file\n";
//        exit;

        $expected_response = $this->getExpectedResponseWithCorrectMsElapsed($response,$expected_response_file);
        $this->assertEquals($expected_response,$response);
    }

    /**
     * @param Reader|BundledReader $Reader
     * @throws Exception
     * @dataProvider readerProvider
     */
    public function testFileHasDataAndResultHasDataWithoutAggregationIgnoresAggregateMeta($Reader) {
        $expected_response_file = self::FIXTURES_DIR . "clicks--reader_response_with_data_not_aggregated_v1_0_7_bundle.txt";
        $workload_array = $this->getWorkloadArray();
        $workload_array["do_aggregate"] = false;
        $workload_array["do_aggregate_meta"] = true;

        $Reader->runFromWorkload(json_encode($workload_array));
        $response = $Reader->getResponsePayload();

//        //For updating the test files
//        file_put_contents($expected_response_file,$response);
//        print "Saved to:\n$expected_response_file\n";
//        exit;

        //Same expected results as the test above, so we use the same file.
        $expected_response = $this->getExpectedResponseWithCorrectMsElapsed($response,$expected_response_file);
        $this->assertEquals($expected_response,$response);
    }

    /**
     * @param Reader|BundledReader $Reader
     * @throws Exception
     * @dataProvider readerProvider
     */
    public function testFileHasDataAndResultIsEmpty($Reader) {
        $expected_response_file = self::FIXTURES_DIR . "clicks--reader_response_empty_result.txt";
        $workload_array = $this->getWorkloadArray();
        $workload_array["constraints"][0][0] = [
            "name" => "platform_id",
            "comparator" => Constraint::EQUALS,
            "value" => 9,
        ];

        $Reader->runFromWorkload(json_encode($workload_array));
        $response = $Reader->getResponsePayload();

//        //For updating the test files
//        file_put_contents($expected_response_file,$response);
//        print "Saved to:\n$expected_response_file\n";
//        exit;

        $expected_response = $this->getExpectedResponseWithCorrectMsElapsed($response,$expected_response_file);
        $this->assertEquals($expected_response,$response);
    }

    /**
     * @param Reader|BundledReader $Reader
     * @throws Exception
     * @dataProvider readerProvider
     */
    public function testFileHasNoData($Reader) {
        $expected_response_file = self::FIXTURES_DIR . "clicks--reader_response_empty_result.txt";
        $workload_array = $this->getWorkloadArray();
        $workload_array["file"] = self::FIXTURES_DIR . 'clicks--no_data.scf';

        $Reader->runFromWorkload(json_encode($workload_array));
        $response = $Reader->getResponsePayload();

        $expected_response = $this->getExpectedResponseWithCorrectMsElapsed($response,$expected_response_file);
        $this->assertEquals($expected_response,$response);
    }

    /**
     * @param Reader|BundledReader $Reader
     * @throws Exception
     * @dataProvider readerProvider
     */
    public function testErrorResponse($Reader) {
        $workload_array = $this->getWorkloadArray();
        $workload_array["constraints"][0][0] = [
            "name" => "foobar",
            "comparator" => Constraint::GREATER_THAN,
            "value" => 0,
        ];

        //Not using expectedExceptionMessage because I also want to check contents of getResults() and getMetadata().
        $thrown = false;
        try {
            $Reader->runFromWorkload(json_encode($workload_array));
        } catch (\Throwable $e) {
            $thrown = true;
            $this->assertStringContainsString("column 'foobar' not found",$e->getMessage());
        }

        $this->assertTrue($thrown);
        $this->assertEquals([],$Reader->getResults());
        $error = 'EnvoyMediaGroup\\Columna\\ConstraintParser::validateConstraints column \'foobar\' not found in metadata of file.';
        if (is_a($Reader,BundledReader::class)) {
            $error = str_replace("ConstraintParser","BundledConstraintParser",$error);
        }

        $metadata = $Reader->getMetadata();
        $expected = [
            'date' => '2022-07-08',
            'metric' => 'clicks',
            'status' => 'error',
            'error' => $error,
            'host' => 'columna',
            'ms_elapsed' => $metadata['ms_elapsed'],
        ];
        $this->assertEquals($expected,$metadata);
    }

    /**
     * @param Reader|BundledReader $Reader
     * @throws Exception
     * @dataProvider readerProvider
     */
    public function testGetFileMetadata($Reader) {
        $file = self::FIXTURES_DIR . 'clicks--no_data.scf';
        $result = $Reader->getFileMetadata($file);
        $expected = [
            "date" => "2022-07-08",
            "metric" => "clicks",
            "status" => "no data",
            "lib_version" => 1,
        ];
        $this->assertEquals($expected,$result);
    }

    /**
     * @param Reader|BundledReader $Reader
     * @throws Exception
     * @dataProvider readerProvider
     */
    public function testThrowsOnMissingFile($Reader) {
        $workload_array = $this->getWorkloadArray();
        $workload_array["file"] = "/tmp/foobar.nonce";
        $workload_array["date"] = "2001-01-01";

        $this->expectExceptionMessage("Failed to open stream: No such file or directory");
        $Reader->runFromWorkload(json_encode($workload_array));
    }

    /**
     * @param Reader|BundledReader $Reader
     * @throws Exception
     * @dataProvider readerProvider
     */
    public function testThrowsOnMalformedFile($Reader) {
        $workload_array = $this->getWorkloadArray();
        $workload_array["file"] = self::FIXTURES_DIR . 'clicks--malformed.scf';

        $this->expectException("JsonException");
        $Reader->runFromWorkload(json_encode($workload_array));
    }

    /**
     * @param Reader|BundledReader $Reader
     * @throws Exception
     * @dataProvider readerProvider
     */
    public function testThrowsOnFileHasWrongDate($Reader) {
        $workload_array = $this->getWorkloadArray();
        $workload_array["date"] = "2021-10-15";

        $this->expectExceptionMessage("does not cover date");
        $Reader->runFromWorkload(json_encode($workload_array));
    }

    /**
     * @param Reader|BundledReader $Reader
     * @throws Exception
     * @dataProvider readerProvider
     */
    public function testThrowsOnInvalidDate($Reader) {
        $workload_array = $this->getWorkloadArray();
        $workload_array["date"] = "2021-13-99";

        $this->expectExceptionMessage("invalid date '2021-13-99'");
        $Reader->runFromWorkload(json_encode($workload_array));
    }

    /**
     * @param Reader|BundledReader $Reader
     * @throws Exception
     * @dataProvider readerProvider
     */
    public function testThrowsOnInvalidMetric($Reader) {
        $workload_array = $this->getWorkloadArray();
        $workload_array["metric"] = "foobar";

        $this->expectExceptionMessage("does not cover metric 'foobar'");
        $Reader->runFromWorkload(json_encode($workload_array));
    }

    /**
     * @param Reader|BundledReader $Reader
     * @throws Exception
     * @dataProvider readerProvider
     */
    public function testThrowsOnFileVersionGreaterThanReaderVersion($Reader) {
        $workload_array = $this->getWorkloadArray();
        $workload_array["file"] = self::FIXTURES_DIR . "clicks--no_data_future_version.scf";

        $this->expectExceptionMessage("greater than Reader major version");
        $Reader->runFromWorkload(json_encode($workload_array));
    }

    /**
     * @param Reader|BundledReader $Reader
     * @throws Exception
     * @dataProvider readerProvider
     */
    public function testThrowsOnInvalidDimension($Reader) {
        $workload_array = $this->getWorkloadArray();
        $workload_array["dimensions"][] = "bazqux";

        $this->expectExceptionMessage("required column 'bazqux' does not exist");
        $Reader->runFromWorkload(json_encode($workload_array));
    }

    /**
     * @param Reader|BundledReader $Reader
     * @throws Exception
     * @dataProvider readerProvider
     */
    public function testThrowsOnInvalidConstraint($Reader) {
        $workload_array = $this->getWorkloadArray();
        $workload_array["constraints"][0][] = ["not" => "valid"];

        $this->expectExceptionMessage("constraint did not contain name, comparator, and value");
        $Reader->runFromWorkload(json_encode($workload_array));
    }

    /**
     * @param Reader|BundledReader $Reader
     * @throws Exception
     * @dataProvider readerProvider
     */
    public function testThrowsOnInvalidFile($Reader) {
        $workload_array = $this->getWorkloadArray();
        $workload_array["file"] = 103.2;

        $this->expectExceptionMessage("Failed to open stream: No such file or directory");
        $Reader->runFromWorkload(json_encode($workload_array));
    }

    /**
     * @param Reader|BundledReader $Reader
     * @throws Exception
     * @dataProvider readerProvider
     */
    public function testThrowsOnInvalidWorkload($Reader) {
        $this->expectException("JsonException");
        $Reader->runFromWorkload("This is not json");
    }

    /**
     * @param $reader_class
     * @throws Exception
     * @return void
     * @dataProvider readerClassProvider
     */
    public function testThrowsErrorExceptionOnWarning($reader_class) {
        $Reader = new $reader_class();
        $workload = $this->getWorkloadArray();
        $workload['constraints'] = [[[
            'name' => 'car_make',
            'comparator' => Constraint::REGEX,
            'value' => '/[/',
        ]]];
        $previous_handler = get_error_handler();
        // PHPUnit disables warning reporting while its own handler is installed.
        $previous_reporting = error_reporting(E_ALL);

        try {
            $Reader->run($workload['date'], $workload['metric'], $workload['dimensions'], $workload['constraints'], false, false, $workload['file']);
            $this->fail('Expected a warning to throw ErrorException.');
        } catch (\ErrorException $e) {
            $this->assertStringContainsString('preg_match(): Compilation failed: missing terminating ] for character class', $e->getMessage());
        } finally {
            error_reporting($previous_reporting);
            $this->assertSame($previous_handler, get_error_handler());
        }
    }

    /**
     * @dataProvider readerProvider
     */
    public function testEmptyConstraintGroupsClearResultsOnReuse($Reader) {
        $workload = $this->getWorkloadArray();
        foreach ([[], [[]]] as $constraints) {
            $reader_class = get_class($Reader);
            $Reader = new $reader_class();
            $empty_workload = $workload;
            $empty_workload['constraints'] = $constraints;
            $Reader->runFromWorkload(json_encode($empty_workload));
            $this->assertSame([], $Reader->getResults());
            $this->assertSame('empty', $Reader->getMetadata()['status']);

            $Reader->runFromWorkload(json_encode($workload));
            $this->assertNotEmpty($Reader->getResults());
            $this->assertSame('success', $Reader->getMetadata()['status']);

            $Reader->run($workload['date'], $workload['metric'], $workload['dimensions'], $constraints, true, false, $workload['file']);

            $this->assertSame([], $Reader->getResults());
            $metadata = $Reader->getMetadata();
            $this->assertSame([
                'date' => '2022-07-08',
                'metric' => 'clicks',
                'status' => 'empty',
                'host' => $metadata['host'],
                'ms_elapsed' => $metadata['ms_elapsed'],
            ], $metadata);
        }
    }

    public function testSubclassCanFilterOutMatchingRows() {
        $workload = $this->getWorkloadArray();
        $Reader = new Reader();
        $Reader->runFromWorkload(json_encode($workload));
        $this->assertNotEmpty($Reader->getResults());

        $Reader = new class extends Reader {
            protected function applyConstraints(array $data_set, array $constraints): array {
                return [];
            }
        };
        $Reader->runFromWorkload(json_encode($workload));

        $this->assertSame([], $Reader->getResults());
        $this->assertSame('empty', $Reader->getMetadata()['status']);
    }

    /**
     * @dataProvider readerProvider
     */
    public function testUnequalColumnsReportMissingColumnAndClearResults($Reader) {
        $workload = $this->getWorkloadArray();
        $Reader->runFromWorkload(json_encode($workload));
        $this->assertNotEmpty($Reader->getResults());

        $file = tempnam(sys_get_temp_dir(), 'columna-unequal-');
        $previous_reporting = error_reporting(E_ALL);
        try {
            $header = [
                'date' => '2022-07-08',
                'metric' => 'clicks',
                'status' => 'has data',
                'lib_version' => 1,
                'column_meta' => [
                    'clicks' => [
                        'definition' => ['axis_type' => 'metric', 'name' => 'clicks', 'data_type' => 'int', 'precision' => null, 'empty_value' => 0],
                        'offset' => 0,
                    ],
                    'platform_id' => [
                        'definition' => ['axis_type' => 'dimension', 'name' => 'platform_id', 'data_type' => 'int', 'precision' => null, 'empty_value' => 0],
                        'offset' => 6,
                    ],
                ],
            ];
            // The third row lacks column 1; its row index is 2.
            file_put_contents($file, json_encode($header)."\n1,2,3\n4,5\n");
            $workload['file'] = $file;
            $workload['dimensions'] = ['platform_id'];
            $workload['constraints'] = [[[
                'name' => 'platform_id',
                'comparator' => Constraint::GREATER_THAN,
                'value' => 0,
            ]]];

            $thrown = false;
            try {
                $Reader->runFromWorkload(json_encode($workload));
            } catch (\ErrorException $e) {
                $thrown = true;
                $this->assertSame('Undefined array key 1', $e->getMessage());
            }
            $this->assertTrue($thrown);
            $this->assertSame([], $Reader->getResults());
            $metadata = $Reader->getMetadata();
            $this->assertSame([
                'date' => '2022-07-08',
                'metric' => 'clicks',
                'status' => 'error',
                'error' => 'Undefined array key 1',
                'host' => $metadata['host'],
                'ms_elapsed' => $metadata['ms_elapsed'],
            ], $metadata);
        } finally {
            error_reporting($previous_reporting);
            unlink($file);
        }
    }

    /**
     * @dataProvider readerProvider
     */
    public function testCountHintDoesNotChangeOrderedTypedRows($Reader) {
        $file = tempnam(sys_get_temp_dir(), 'columna-count-');
        try {
            $header = [
                'date' => '2022-07-08',
                'metric' => 'clicks',
                'status' => 'has data',
                'lib_version' => 1,
                'column_meta' => [
                    'clicks' => [
                        'definition' => ['axis_type' => 'metric', 'name' => 'clicks', 'data_type' => 'float', 'precision' => 2, 'empty_value' => 0.0],
                        'offset' => 0,
                    ],
                ],
            ];
            $constraints = [[['name' => 'clicks', 'comparator' => Constraint::GREATER_THAN, 'value' => -3]]];
            $expected = [1.23, -2.35, 0.0, 4.57, 4.57, 4.57, 8.77, 8.77];
            $columns = [
                // Singletons hide the first marker; zero drops a token and 0003 repeats three times.
                'rle' => "1.234,-2.345,0,9\0360,4.567\0360003,8.765\0362\n",
                'plain' => "1.234,-2.345,0,4.567,4.567,4.567,8.765,8.765\n",
            ];
            $hints = ['missing' => [], 'under' => ['count' => 1], 'over' => ['count' => 100],
                'token count' => ['count' => 6], 'string' => ['count' => '8'],
                'array' => ['count' => [8]], 'zero' => ['count' => 0], 'true count' => ['count' => 8]];
            foreach ($columns as $encoding => $column) {
                foreach ($hints as $hint => $metadata_hint) {
                    file_put_contents($file, json_encode($header + $metadata_hint)."\n".$column);
                    $Reader->run('2022-07-08', 'clicks', [], $constraints, false, false, $file);

                    $case = $encoding.' / '.$hint;
                    $this->assertSame($expected, array_column($Reader->getResults(), 1), $case);
                    $this->assertCount(8, $Reader->getResults(), $case);
                    $this->assertSame(8, $Reader->getMetadata()['matched_row_count'], $case);
                    $this->assertSame(8, $Reader->getMetadata()['result_row_count'], $case);
                }
            }
        } finally {
            unlink($file);
        }
    }

    /**
     * @dataProvider readerProvider
     */
    public function testCanonicalCountHintPreservesBooleanRunsAfterSingletons($Reader) {
        $file = tempnam(sys_get_temp_dir(), 'columna-count-hint-');
        try {
            $header = [
                'date' => '2022-07-08', 'metric' => 'clicks',
                'status' => 'has data', 'lib_version' => 1, 'count' => 6,
                'column_meta' => [
                    'clicks' => [
                        'definition' => ['axis_type' => 'metric', 'name' => 'clicks', 'data_type' => 'bool', 'precision' => null, 'empty_value' => false],
                        'offset' => 0,
                    ],
                ],
            ];
            file_put_contents($file, json_encode($header)."\n0,1,0,1\0363,1\0360\n");
            $constraints = [
                [['name' => 'clicks', 'comparator' => Constraint::EQUALS, 'value' => false]],
                [['name' => 'clicks', 'comparator' => Constraint::EQUALS, 'value' => true]],
            ];

            $Reader->run('2022-07-08', 'clicks', [], $constraints, false, false, $file);

            $this->assertSame([false, true, false, true, true, true], array_column($Reader->getResults(), 1));
            $this->assertCount(6, $Reader->getResults());
            $this->assertSame(6, $Reader->getMetadata()['matched_row_count']);
            $this->assertSame(6, $Reader->getMetadata()['result_row_count']);
        } finally {
            unlink($file);
        }
    }

    /**
     * @return array
     */
    protected function getWorkloadArray(): array {
        $array = $this->getWorkloadArrayWithoutFile();
        $array['file'] = self::FIXTURES_DIR . "clicks--has_data_with_csort.scf";
        return $array;
    }

}
