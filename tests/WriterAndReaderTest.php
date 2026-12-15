<?php

namespace EnvoyMediaGroup\Columna\Tests;

use EnvoyMediaGroup\Columna\BundledReader;
use EnvoyMediaGroup\Columna\Constraint;
use EnvoyMediaGroup\Columna\ColumnDefinition;
use EnvoyMediaGroup\Columna\CombinedWriter;
use EnvoyMediaGroup\Columna\Writer;
use EnvoyMediaGroup\Columna\Reader;
use EnvoyMediaGroup\Columna\Response;

/**
 * @covers Writer
 * @covers Reader
 */
class WriterAndReaderTest extends WriterAbstractTestCase {
    use \ReaderTestTrait;

    /**
     * @param Reader|BundledReader $Reader
     * @throws \JsonException
     * @throws \Throwable
     * @return void
     * @dataProvider readerProvider
     */
    public function testWritesAndReadsFileWithDataWithCardinalitySort($Reader) {
        $workload_array = $this->getWorkloadArray();

        $Writer = new Writer($this->getMockFileHelper());
        $Writer->writeFile(
            self::TEST_DATE,
            $this->getMetricDefinitionClicks(),
            $this->getAllDimensionDefinitions(),
            $this->getRowBasedHeaders(),
            $this->getRowBasedData(),
            self::TEST_OUTPUT_FILE,
            true,
            true
        );

        $expected_file = self::FIXTURES_DIR . 'clicks--has_data_with_csort.scf';
        $this->assertFileEqualsBrief($expected_file,self::TEST_OUTPUT_FILE);

        $Reader->runFromWorkload(json_encode($workload_array));
        $response = $Reader->getResponsePayload();

        $expected_response_file = self::FIXTURES_DIR . "clicks--reader_response_with_data_aggregated_no_meta_with_csort.txt";
        $expected_response = $this->getExpectedResponseWithCorrectMsElapsed($response,$expected_response_file);
        $this->assertEquals($expected_response,$response);
    }

    /**
     * @param Reader|BundledReader $Reader
     * @throws \JsonException
     * @throws \Throwable
     * @return void
     * @dataProvider readerProvider
     */
    public function testWritesAndReadsFileWithDataWithoutCardinalitySort($Reader) {
        $expected_response_file = self::FIXTURES_DIR . "clicks--reader_response_with_data_aggregated_no_meta_no_csort.txt";
        $workload_array = $this->getWorkloadArray();

        $Writer = new Writer($this->getMockFileHelper());
        $Writer->writeFile(
            self::TEST_DATE,
            $this->getMetricDefinitionClicks(),
            $this->getAllDimensionDefinitions(),
            $this->getRowBasedHeaders(),
            $this->getRowBasedData(),
            self::TEST_OUTPUT_FILE,
            true,
            false
        );

        $expected_file = self::FIXTURES_DIR . 'clicks--has_data_no_csort.scf';
        $this->assertFileEqualsBrief($expected_file,self::TEST_OUTPUT_FILE);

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
     * @throws \JsonException
     * @throws \Throwable
     * @return void
     * @dataProvider readerProvider
     */
    public function testWritesAndReadsFileWithDataContainingNulls($Reader) {
        $expected_response_file = self::FIXTURES_DIR . "clicks--reader_response_with_data_containing_nulls.txt";
        $workload_array = $this->getWorkloadArray();
        $workload_array["constraints"] = Array(
            0 => Array(
                0 => Array(
                    'name' => 'card_type',
                    'comparator' => Constraint::CONTAINS_IN,
                    'value' => ['diner','visa'],
                ),
            ),
        );
        $row_based_data = $this->getRowBasedData();
        //Smaller data set for this one
        $row_based_data = array_slice($row_based_data,0,10,true);
        $row_based_data[3][2] = null; //clicks is null
        $row_based_data[7][5] = null; //first_name is null

        $Writer = new Writer($this->getMockFileHelper());
        $Writer->writeFile(
            self::TEST_DATE,
            $this->getMetricDefinitionClicks(),
            $this->getAllDimensionDefinitions(),
            $this->getRowBasedHeaders(),
            $row_based_data,
            self::TEST_OUTPUT_FILE,
            true,
            false
        );

        $expected_file = self::FIXTURES_DIR . 'clicks--nulls_filled.scf';
        $this->assertFileEqualsBrief($expected_file,self::TEST_OUTPUT_FILE);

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
     * @throws \JsonException
     * @throws \Throwable
     * @return void
     * @dataProvider readerProvider
     */
    public function testWritesAndReadsFileWithDataNotAlphabetized($Reader) {
        $expected_response_file = self::FIXTURES_DIR . "clicks--reader_response_with_data_not_alphabetized.txt";
        $workload_array = $this->getWorkloadArray();
        $workload_array["dimensions"] = ["platform_id"];
        $workload_array["constraints"] = Array(
            0 => Array(
                0 => Array(
                    'name' => 'email',
                    'comparator' => Constraint::ENDS_WITH,
                    'value' => '@foo.com',
                ),
            ),
        );
        $row_based_headers = [
            'site_id',
            'clicks',
            'platform_id',
            'email',
        ];
        $row_based_data = [
            [
                13,
                4,
                5,
                'a@foo.com',
            ],
            [
                9,
                11,
                5,
                'b@foo.com',
            ],
            [
                47,
                1,
                7,
                'c@foo.com',
            ],
        ];
        $AllDimensionDefs = $this->getAllDimensionDefinitions();
        $DimensionDefs = [];
        foreach ($AllDimensionDefs as $DimensionDef) {
            if (in_array($DimensionDef->getName(),['site_id','platform_id','email']) ) {
                $DimensionDefs[] = $DimensionDef;
            }
        }

        $Writer = new Writer($this->getMockFileHelper());
        $Writer->writeFile(
            self::TEST_DATE,
            $this->getMetricDefinitionClicks(),
            $DimensionDefs,
            $row_based_headers,
            $row_based_data,
            self::TEST_OUTPUT_FILE,
            true,
            false
        );

        $expected_file = self::FIXTURES_DIR . 'clicks--alpha_sorted.scf';
        $this->assertFileEqualsBrief($expected_file,self::TEST_OUTPUT_FILE);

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
     * @throws \JsonException
     * @throws \Throwable
     * @return void
     * @dataProvider readerProvider
     */
    public function testWritesAndReadsFileWithNoData($Reader) {
        $row_based_data = [];
        $workload_array = $this->getWorkloadArray();

        $Writer = new Writer($this->getMockFileHelper());
        $Writer->writeFile(
            self::TEST_DATE,
            $this->getMetricDefinitionClicks(),
            $this->getAllDimensionDefinitions(),
            $this->getRowBasedHeaders(),
            $row_based_data,
            self::TEST_OUTPUT_FILE
        );
        $expected_file = self::FIXTURES_DIR . 'clicks--no_data.scf';
        $this->assertFileEqualsBrief($expected_file,self::TEST_OUTPUT_FILE);

        $Reader->runFromWorkload(json_encode($workload_array));
        $response = $Reader->getResponsePayload();

        $expected_response_file = self::FIXTURES_DIR . "clicks--reader_response_empty_result.txt";
        $expected_response = $this->getExpectedResponseWithCorrectMsElapsed($response,$expected_response_file);
        $this->assertEquals($expected_response,$response);
    }

    /**
     * @param Reader|BundledReader $Reader
     * @throws \JsonException
     * @throws \Throwable
     * @return void
     * @dataProvider readerProvider
     */
    public function testWritesAndReadsFileWithValuesContainingEscapeCharactersAndBools($Reader) {
        $row_based_headers = [
            0 => "bar",
            1 => "foo0",
            2 => "foo1",
            3 => "foo2",
            4 => "foo3",
            5 => "foo4",
            6 => "foo5",
            7 => "foo6",
            8 => "foo7",
            9 => "foo8",
            10 => "foo9",
        ];
        $input_first_row = [
            0 => 123,
            1 => 'chapter 7 bankruptcy on credit for how long',
            2 => 'chapter 7 "bankruptcy" on credit for how long\\',
            3 => 'chapter 7 \\"bankruptcy" on credit for how long\\',
            4 => 'chapter 7 \"bankruptcy" /on, \/credit \for how long\\',
            5 => ',chapter 7 \"bankruptcy" /on, \/credit \for how long\\,',
            6 => '\,chapter 7 \"bankruptcy" /on, \/credit \for how long\\\,',
            7 => '\,chapter 7 \"bankruptcy" /on, \/credit \for how long\\\,',
            8 => json_encode(['\,chapter 7 \"bankruptcy" /on, \/credit \for how long\\']),
            9 => true,
            10 => false,
        ];
        $row_based_data = [
            0 => $input_first_row,
        ];

        $workload_array = Array(
            'date' => self::TEST_DATE,
            'metric' => 'bar',
            'dimensions' => Array("foo0","foo1","foo2","foo3","foo4","foo5","foo6","foo7","foo8","foo9"),
            'constraints' => Array(
                0 => Array(
                    0 => Array(
                        'name' => 'foo0',
                        'comparator' => Constraint::NOT_EQUALS,
                        'value' => '',
                    ),
                ),
            ),
            'do_aggregate' => false,
            'do_aggregate_meta' => false,
            'file' => self::TEST_OUTPUT_FILE,
        );

        $MetricDefinition = new ColumnDefinition(
            ColumnDefinition::AXIS_TYPE_METRIC,
            'bar',
            ColumnDefinition::DATA_TYPE_INT,
            null,
            0
        );
        $DimensionDefinitions = [
            "foo0" => new ColumnDefinition(ColumnDefinition::AXIS_TYPE_DIMENSION,"foo0",ColumnDefinition::DATA_TYPE_STRING,null,''),
            "foo1" => new ColumnDefinition(ColumnDefinition::AXIS_TYPE_DIMENSION,"foo1",ColumnDefinition::DATA_TYPE_STRING,null,''),
            "foo2" => new ColumnDefinition(ColumnDefinition::AXIS_TYPE_DIMENSION,"foo2",ColumnDefinition::DATA_TYPE_STRING,null,''),
            "foo3" => new ColumnDefinition(ColumnDefinition::AXIS_TYPE_DIMENSION,"foo3",ColumnDefinition::DATA_TYPE_STRING,null,''),
            "foo4" => new ColumnDefinition(ColumnDefinition::AXIS_TYPE_DIMENSION,"foo4",ColumnDefinition::DATA_TYPE_STRING,null,''),
            "foo5" => new ColumnDefinition(ColumnDefinition::AXIS_TYPE_DIMENSION,"foo5",ColumnDefinition::DATA_TYPE_STRING,null,''),
            "foo6" => new ColumnDefinition(ColumnDefinition::AXIS_TYPE_DIMENSION,"foo6",ColumnDefinition::DATA_TYPE_STRING,null,''),
            "foo7" => new ColumnDefinition(ColumnDefinition::AXIS_TYPE_DIMENSION,"foo7",ColumnDefinition::DATA_TYPE_STRING,null,''),
            "foo8" => new ColumnDefinition(ColumnDefinition::AXIS_TYPE_DIMENSION,"foo8",ColumnDefinition::DATA_TYPE_BOOL,null,false),
            "foo9" => new ColumnDefinition(ColumnDefinition::AXIS_TYPE_DIMENSION,"foo9",ColumnDefinition::DATA_TYPE_BOOL,null,false),
        ];

        $Writer = new Writer($this->getMockFileHelper());
        $Writer->writeFile(
            self::TEST_DATE,
            $MetricDefinition,
            $DimensionDefinitions,
            $row_based_headers,
            $row_based_data,
            self::TEST_OUTPUT_FILE
        );

        $Reader->runFromWorkload(json_encode($workload_array));
        $result_first_row = $Reader->getResults()[0];
        array_shift($result_first_row); //Ignore the md5 hash
        $this->assertSame(array_values($input_first_row),$result_first_row);

        $expected_response = <<<'END'
{"date":"2022-07-08","metric":"bar","status":"success","min":123,"max":123,"sum":123,"matched_row_count":1,"column_meta":[{"definition":{"axis_type":"dimension","name":"md5","data_type":"string","empty_value":""},"index":0},{"definition":{"axis_type":"metric","name":"bar","data_type":"int","precision":null,"empty_value":0},"index":1},{"definition":{"axis_type":"dimension","name":"foo0","data_type":"string","precision":null,"empty_value":""},"index":2},{"definition":{"axis_type":"dimension","name":"foo1","data_type":"string","precision":null,"empty_value":""},"index":3},{"definition":{"axis_type":"dimension","name":"foo2","data_type":"string","precision":null,"empty_value":""},"index":4},{"definition":{"axis_type":"dimension","name":"foo3","data_type":"string","precision":null,"empty_value":""},"index":5},{"definition":{"axis_type":"dimension","name":"foo4","data_type":"string","precision":null,"empty_value":""},"index":6},{"definition":{"axis_type":"dimension","name":"foo5","data_type":"string","precision":null,"empty_value":""},"index":7},{"definition":{"axis_type":"dimension","name":"foo6","data_type":"string","precision":null,"empty_value":""},"index":8},{"definition":{"axis_type":"dimension","name":"foo7","data_type":"string","precision":null,"empty_value":""},"index":9},{"definition":{"axis_type":"dimension","name":"foo8","data_type":"bool","precision":null,"empty_value":false},"index":10},{"definition":{"axis_type":"dimension","name":"foo9","data_type":"bool","precision":null,"empty_value":false},"index":11}],"is_aggregated":false,"aggregate_includes_meta":false,"host":"columna","result_row_count":1,"ms_elapsed":0.00970005989074707}
2fe3471a180ff2b973440384218e1af8,123,"chapter 7 bankruptcy on credit for how long","chapter 7 \"bankruptcy\" on credit for how long\\","chapter 7 \\\"bankruptcy\" on credit for how long\\","chapter 7 \\\"bankruptcy\" /on, \\/credit \\for how long\\",",chapter 7 \\\"bankruptcy\" /on, \\/credit \\for how long\\,","\\,chapter 7 \\\"bankruptcy\" /on, \\/credit \\for how long\\\\,","\\,chapter 7 \\\"bankruptcy\" /on, \\/credit \\for how long\\\\,","[\"\\\\,chapter 7 \\\\\\\"bankruptcy\\\" \\/on, \\\\\\/credit \\\\for how long\\\\\"]",1,0
END;
        $expected_response = trim($expected_response);
        $response = $Reader->getResponsePayload();
        $response_ms_elapsed = $this->extractMsElapsedString($response);
        $expected_ms_elapsed_string = $this->extractMsElapsedString($expected_response);
        $expected_response = str_replace($expected_ms_elapsed_string,$response_ms_elapsed,$expected_response);

        $this->assertSame($expected_response,$response);
    }

    /** @dataProvider readerProvider */
    public function testSparseMatchesAcrossBlocksPreserveAggregationOrder($Reader) {
        $dimensions = [
            new ColumnDefinition('dimension','a','string',null,''),
            new ColumnDefinition('dimension','hidden','int',null,0),
            new ColumnDefinition('dimension','z','string',null,''),
        ];
        $rows = array_fill(0,8201,['filler',999,0,'none']);
        // Two full 4096-row blocks and a partial block; hidden is never projected.
        $rows[1] = ['b',4,3,'x'];
        $rows[4095] = ['a',-2,2,'y'];
        $rows[4096] = ['b',7,2,'x'];
        $rows[8191] = ['a',5,1,'y'];
        $rows[8200] = ['b',4,1,'x'];
        $rows[17] = ['b',999,0,'x']; // Fails the AND even though a matches.
        (new Writer())->writeFile(
            self::TEST_DATE,$this->getMetricDefinitionClicks(),$dimensions,
            ['a','clicks','hidden','z'],$rows,self::TEST_OUTPUT_FILE,true,false
        );
        $constraints = [
            [(new Constraint('a',Constraint::EQUALS,'b'))->toArray(),
             (new Constraint('hidden',Constraint::GREATER_THAN,0))->toArray()],
            [(new Constraint('hidden',Constraint::EQUALS,2))->toArray()],
            [(new Constraint('hidden',Constraint::EQUALS,1))->toArray()],
        ];
        $b = md5('b~x');
        $a = md5('a~y');
        foreach ([[true,false],[true,true],[false,false]] as [$aggregate,$meta]) {
            $Reader->run(self::TEST_DATE,'clicks',['z','a'],$constraints,$aggregate,$meta,self::TEST_OUTPUT_FILE);
            $expected = $aggregate ? [[$b,'b',15,'x'],[$a,'a',3,'y']] : [
                [md5('b~4~x'),'b',4,'x'],[md5('a~-2~y'),'a',-2,'y'],
                [md5('b~7~x'),'b',7,'x'],[md5('a~5~y'),'a',5,'y'],
                [md5('b~4~x'),'b',4,'x'],
            ];
            if ($meta) {
                $expected = [[$b,'b',['sum'=>15,'min'=>4,'max'=>7,'cnt'=>3],'x'],
                    [$a,'a',['sum'=>3,'min'=>-2,'max'=>5,'cnt'=>2],'y']];
            }
            $this->assertSame($expected,$Reader->getResults());
            $metadata = $Reader->getMetadata();
            $this->assertSame([-2,7,18,5,$aggregate ? 2 : 5,$aggregate,$meta],[
                $metadata['min'],$metadata['max'],$metadata['sum'],$metadata['matched_row_count'],
                $metadata['result_row_count'],$metadata['is_aggregated'],$metadata['aggregate_includes_meta'],
            ]);
            $this->assertSame('clicks',$metadata['column_meta'][2]['definition']['name']);
            $response = new Response($Reader->getResponsePayload());
            $this->assertSame($aggregate ? $expected : array_slice($expected,0,4),array_values($response->getResults()));
        }
    }

    /** @dataProvider readerProvider */
    public function testCombinedRunsPreserveTypedValuesAndAlignmentAcrossBlocks($Reader) {
        $dimensions = [new ColumnDefinition('dimension','flag','bool',null,false),
            new ColumnDefinition('dimension','rate','float',2,0.0)];
        $base = sys_get_temp_dir().'/columna-'.bin2hex(random_bytes(8));
        $paths = [$base.'-prefix.scf',$base.'-runs.scf',$base.'-suffix.scf',$base.'-combined.scf'];
        $segments = [
            [[-3,false,0.126],[-2,true,0.254],[-1,false,0.376]],
            array_merge(array_fill(0,4093,[2,false,1.234]),array_fill(0,4096,[2,true,1.234]),
                array_fill(0,4096,[5,true,2.346]),array_fill(0,3,[5,false,3.456])),
            [[7,true,4.567],[11,false,5.678]],
        ];
        try {
            foreach ($segments as $i => $rows) {
                (new Writer())->writeFile(self::TEST_DATE,$this->getMetricDefinitionClicks(),$dimensions,
                    ['clicks','flag','rate'],$rows,$paths[$i],$i === 1,false);
            }
            (new CombinedWriter())->writeCombinedFile(self::TEST_DATE,$this->getMetricDefinitionClicks(),
                $dimensions,array_slice($paths,0,3),$paths[3]);
            $Reader->run(self::TEST_DATE,'clicks',['rate','flag'],[
                [(new Constraint('clicks',Constraint::GREATER_THAN_OR_EQUALS,-3))->toArray()],
            ],false,false,$paths[3]);
            $results = $Reader->getResults();
            $this->assertCount(12293,$results);
            // Prefix fills three slots; clicks/rate then span a boundary and a whole block.
            foreach ([0=>[-3,false,0.13],2=>[-1,false,0.38],3=>[2,false,1.23],
                4095=>[2,false,1.23],4096=>[2,true,1.23],8191=>[2,true,1.23],
                8192=>[5,true,2.35],12287=>[5,true,2.35],12288=>[5,false,3.46],
                12290=>[5,false,3.46],12291=>[7,true,4.57],12292=>[11,false,5.68]] as $index => $expected) {
                $this->assertSame($expected,array_slice($results[$index],1),'Row '.$index);
            }
            $metadata = $Reader->getMetadata();
            $this->assertSame([-3,11,36885,12293,12293],[$metadata['min'],$metadata['max'],
                $metadata['sum'],$metadata['matched_row_count'],$metadata['result_row_count']]);
            $Reader->run(self::TEST_DATE,'clicks',['rate'],[
                [(new Constraint('flag',Constraint::EQUALS,false))->toArray()],
            ],true,true,$paths[3]);
            $expected = [
                [['sum'=>-3,'min'=>-3,'max'=>-3,'cnt'=>1],0.13],
                [['sum'=>-1,'min'=>-1,'max'=>-1,'cnt'=>1],0.38],
                [['sum'=>8186,'min'=>2,'max'=>2,'cnt'=>4093],1.23],
                [['sum'=>15,'min'=>5,'max'=>5,'cnt'=>3],3.46],
                [['sum'=>11,'min'=>11,'max'=>11,'cnt'=>1],5.68],
            ];
            $this->assertSame($expected,array_map(fn($row) => array_slice($row,1),$Reader->getResults()));
            $metadata = $Reader->getMetadata();
            $this->assertSame([-3,11,8208,4099,5],[$metadata['min'],$metadata['max'],
                $metadata['sum'],$metadata['matched_row_count'],$metadata['result_row_count']]);
            $response = new Response($Reader->getResponsePayload());
            $this->assertSame($expected,array_map(fn($row) => array_slice($row,1),array_values($response->getResults())));
        } finally {
            foreach ($paths as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
        }
    }

    /** @dataProvider readerProvider */
    public function testRawHashCollisionKeepsEveryReaderRowAndLastResponseRow($Reader) {
        $dimensions = [new ColumnDefinition('dimension','a','string',null,''),
            new ColumnDefinition('dimension','z','string',null,'')];
        (new Writer())->writeFile(
            self::TEST_DATE,$this->getMetricDefinitionClicks(),$dimensions,['a','clicks','z'],
            [['a~2',2,'c'],['a',2,'2~c']],self::TEST_OUTPUT_FILE,true,false
        );
        $Reader->run(self::TEST_DATE,'clicks',['a','z'],[
            [(new Constraint('clicks',Constraint::EQUALS,2))->toArray()],
        ],false,false,self::TEST_OUTPUT_FILE);
        $hash = md5('a~2~2~c');
        $this->assertSame([[$hash,'a~2',2,'c'],[$hash,'a',2,'2~c']],$Reader->getResults());
        $response = new Response($Reader->getResponsePayload());
        $this->assertSame([$hash=>[$hash,'a',2,'2~c']],$response->getResults());
    }

    /** @dataProvider readerProvider */
    public function testCombinedLiteralAndCompressedSegmentsKeepTypedRowsAligned($Reader) {
        $metric = $this->getMetricDefinitionClicks();
        $dimensions = [
            new ColumnDefinition('dimension','flag','bool',null,false),
            new ColumnDefinition('dimension','fraction','float',3,0.0),
            new ColumnDefinition('dimension','id','int',null,0),
        ];
        $prefix = sys_get_temp_dir() . '/columna-mixed-' . bin2hex(random_bytes(8));
        $paths = [$prefix . '-head.scf',$prefix . '-runs.scf',$prefix . '-tail.scf'];
        $combined = $prefix . '-combined.scf';
        try {
            $segments = [
                [[5,false,1.11119,1],[7,true,2.22229,2],[11,false,3.33339,3]],
                array_merge(array_fill(0,8190,[2,false,1.23456,10]),array_fill(0,4095,[3,true,2.34567,20])),
                [[13,false,4.44449,4],[17,true,5.55559,5]],
            ];
            foreach ($segments as $i => $rows) {
                (new Writer())->writeFile(self::TEST_DATE,$metric,$dimensions,
                    ['clicks','flag','fraction','id'],$rows,$paths[$i],$i === 1,false);
            }
            (new CombinedWriter())->writeCombinedFile(self::TEST_DATE,$metric,$dimensions,$paths,$combined);
            $constraints = [[(new Constraint('id',Constraint::GREATER_THAN,0))->toArray()]];
            $Reader->run(self::TEST_DATE,'clicks',['id','fraction','flag'],$constraints,false,false,$combined);
            $results = $Reader->getResults();
            $this->assertCount(12290,$results);
            // The prefix shifts the long false run across 4096 and 8192; true ends exactly at 12288.
            foreach ([
                0 => [5,false,1.111,1],2 => [11,false,3.333,3],
                3 => [2,false,1.235,10],4095 => [2,false,1.235,10],
                4096 => [2,false,1.235,10],8191 => [2,false,1.235,10],
                8192 => [2,false,1.235,10],8193 => [3,true,2.346,20],
                12287 => [3,true,2.346,20],12288 => [13,false,4.444,4],12289 => [17,true,5.556,5],
            ] as $index => $expected) {
                $this->assertSame($expected,array_slice($results[$index],1),'Row ' . $index);
            }
            $metadata = $Reader->getMetadata();
            $this->assertSame([2,17,28718,12290,12290],[
                $metadata['min'],$metadata['max'],$metadata['sum'],
                $metadata['matched_row_count'],$metadata['result_row_count'],
            ]);
            $Reader->run(self::TEST_DATE,'clicks',['flag'],$constraints,true,true,$combined);
            $expected = [
                [['sum'=>16409,'min'=>2,'max'=>13,'cnt'=>8193],false],
                [['sum'=>12309,'min'=>3,'max'=>17,'cnt'=>4097],true],
            ];
            foreach ([$Reader,new Response($Reader->getResponsePayload())] as $result) {
                $groups = array_values($result->getResults());
                $this->assertCount(2,$groups);
                $this->assertSame($expected,[array_slice($groups[0],1),array_slice($groups[1],1)]);
                $metadata = $result->getMetadata();
                $this->assertSame([28718,12290,2],[
                    $metadata['sum'],$metadata['matched_row_count'],$metadata['result_row_count'],
                ]);
            }
        } finally {
            foreach (array_merge($paths,[$combined]) as $path) {
                if (file_exists($path)) {
                    unlink($path);
                }
            }
        }
    }

    /**
     * @return array
     */
    protected function getWorkloadArray(): array {
        $array = $this->getWorkloadArrayWithoutFile();
        $array['file'] = self::TEST_OUTPUT_FILE;
        return $array;
    }

}
