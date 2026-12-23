<?php

namespace ACMS\Tests;

class ApiEvidenceTest extends ApiTestCase {

    const EVIDENCE_URI = self::ENDPOINT . 'credentials/10/evidence_items';

    public function testCreateEvidence(): void {
        $this->queueResponse(['evidence_item' => ['description' => 'test item']]);
        $evidence_item = array(
            "evidence_item" => array(
                "description" => "test item",
                "category" => "url",
                "url" => "https://www.accredible.com"
            )
        );

        $response = $this->api->create_evidence_item($evidence_item, 10);

        $this->assertRequest('POST', self::EVIDENCE_URI);
        $this->assertSame($evidence_item, $this->lastRequestJson());
        $this->assertEquals("test item", $response->evidence_item->description);
    }

    public function testCreateEvidenceGrade(): void {
        $this->queueResponse(['evidence_item' => ['description' => 'some description']]);

        $this->api->create_evidence_item_grade("90", "some description", 10);

        $this->assertRequest('POST', self::EVIDENCE_URI);
        $this->assertSame([
            'evidence_item' => [
                'description' => 'some description',
                'category' => 'grade',
                'string_object' => '90',
                'hidden' => false,
            ],
        ], $this->lastRequestJson());
    }

    public function testCreateEvidenceGradeRejectsInvalidGrade(): void {
        $this->expectException(\InvalidArgumentException::class);

        $this->api->create_evidence_item_grade("B", "some description", 10);
    }

    public function testCreateEvidenceDuration(): void {
        $this->queueResponse(['evidence_item' => ['description' => 'Completed in 9 days']]);

        $this->api->create_evidence_item_duration("2017-10-01", "2017-10-10", 10);

        $this->assertRequest('POST', self::EVIDENCE_URI);
        $evidence_item = $this->lastRequestJson()['evidence_item'];
        $this->assertSame('Completed in 9 days', $evidence_item['description']);
        $this->assertSame('course_duration', $evidence_item['category']);
        $this->assertSame(
            ['start_date' => '2017-10-01', 'end_date' => '2017-10-10', 'duration_in_days' => 9],
            json_decode($evidence_item['string_object'], true)
        );
    }

    public function testCreateEvidenceDurationOfOneDay(): void {
        $this->queueResponse(['evidence_item' => ['description' => 'Completed in 1 day']]);

        $this->api->create_evidence_item_duration("2017-10-01 20:00", "2017-10-02 08:00", 10);

        $evidence_item = $this->lastRequestJson()['evidence_item'];
        $this->assertSame('Completed in 1 day', $evidence_item['description']);
        $this->assertSame(1, json_decode($evidence_item['string_object'], true)['duration_in_days']);
    }

    public function testCreateEvidenceDurationRejectsSameDay(): void {
        $this->expectException(\InvalidArgumentException::class);

        $this->api->create_evidence_item_duration("2017-10-01", "2017-10-01", 10);
    }

    public function testCreateEvidenceDurationRejectsMissingDates(): void {
        $this->expectException(\InvalidArgumentException::class);

        $this->api->create_evidence_item_duration(null, null, 10);
    }

    public function testCreateEvidenceTranscript(): void {
        $this->queueResponse(['evidence_item' => ['description' => 'Course Transcript']]);
        $transcript = array(
            "first test" => "10",
            "test 2" => "100",
            "third test" => "50"
        );

        $this->api->create_evidence_item_transcript($transcript, 10);

        $this->assertRequest('POST', self::EVIDENCE_URI);
        $evidence_item = $this->lastRequestJson()['evidence_item'];
        $this->assertSame('Course Transcript', $evidence_item['description']);
        $this->assertSame([
            ['category' => 'first test', 'percent' => '10'],
            ['category' => 'test 2', 'percent' => '100'],
            ['category' => 'third test', 'percent' => '50'],
        ], json_decode($evidence_item['string_object'], true));
    }
}
