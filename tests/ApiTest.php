<?php

namespace ACMS\Tests;

use ACMS\Api;
use GuzzleHttp\Exception\ClientException;

class ApiTest extends ApiTestCase {

    public function testSetAPIKey(): void {
        $api_key = "7b47e413b0216b489f0034960db4e84f";
        $api = new Api($api_key);

        $this->assertEquals($api_key, $api->getAPIKey());
    }

    public function testSandboxEndpointInTestMode(): void {
        $api = $this->createApi(true);
        $this->queueResponse(['credential' => ['id' => 10]]);

        $api->get_credential(10);

        $this->assertRequest('GET', 'https://sandbox.api.accredible.com/v1/credentials/10');
    }

    public function testGetCredential(): void {
        $this->queueResponse(['credential' => ['id' => 10, 'recipient' => ['email' => 'john@example.com']]]);

        $credential = $this->api->get_credential(10);

        $this->assertRequest('GET', self::ENDPOINT . 'credentials/10');
        $this->assertEquals(10, $credential->credential->id);
        $this->assertEquals('john@example.com', $credential->credential->recipient->email);
    }

    public function testGetCredentials(): void {
        $this->queueResponse(['credentials' => [['id' => 10]]]);

        $credentials = $this->api->get_credentials(5, 'john+test@example.com', 20, 2);

        $this->assertRequest('GET', self::ENDPOINT . 'all_credentials?group_id=5&email=john%2Btest%40example.com&page_size=20&page=2');
        $this->assertEquals(10, $credentials->credentials[0]->id);
    }

    public function testGetCredentialsWithoutFilters(): void {
        $this->queueResponse(['credentials' => []]);

        $this->api->get_credentials();

        $this->assertRequest('GET', self::ENDPOINT . 'all_credentials?group_id=&email=&page_size=&page=1');
    }

    public function testCreateCredential(): void {
        $this->queueResponse(['credential' => ['id' => 10, 'recipient' => ['name' => 'John Doe']]]);

        $credential = $this->api->create_credential("John Doe", "john@example.com", 5, 42, ['course_id' => 7], ['grade' => 'A']);

        $this->assertRequest('POST', self::ENDPOINT . 'credentials');
        $this->assertSame([
            'credential' => [
                'group_id' => 5,
                'recipient' => ['name' => 'John Doe', 'email' => 'john@example.com', 'id' => 42],
                'issued_on' => null,
                'expired_on' => null,
                'custom_attributes' => ['grade' => 'A'],
                'meta_data' => ['course_id' => 7],
            ],
        ], $this->lastRequestJson());
        $this->assertEquals("John Doe", $credential->credential->recipient->name);
    }

    public function testCreateCredentialLegacy(): void {
        $this->queueResponse(['credential' => ['id' => 10]]);

        $this->api->create_credential_legacy("John Doe", "john@example.com", "Achievement", "2017-10-01", null, "Course", "Description", "https://www.example.com");

        $this->assertRequest('POST', self::ENDPOINT . 'credentials');
        $this->assertSame([
            'credential' => [
                'group_name' => 'Achievement',
                'recipient' => ['name' => 'John Doe', 'email' => 'john@example.com'],
                'issued_on' => '2017-10-01',
                'expired_on' => null,
                'custom_attributes' => null,
                'name' => 'Course',
                'description' => 'Description',
                'course_link' => 'https://www.example.com',
            ],
        ], $this->lastRequestJson());
    }

    public function testUpdateCredentialStripsEmptyKeys(): void {
        $this->queueResponse(['credential' => ['id' => 10]]);

        $this->api->update_credential(10, "Jonathan Doe");

        $this->assertRequest('PUT', self::ENDPOINT . 'credentials/10');
        $this->assertSame(['credential' => ['recipient' => ['name' => 'Jonathan Doe']]], $this->lastRequestJson());
    }

    public function testDeleteCredential(): void {
        $this->queueResponse(['credential' => ['id' => 10]]);

        $response = $this->api->delete_credential(10);

        $this->assertRequest('DELETE', self::ENDPOINT . 'credentials/10');
        $this->assertEquals(10, $response->credential->id);
    }

    public function testCreateGroup(): void {
        $this->queueResponse(['group' => ['id' => 1, 'name' => 'PHPTest']]);

        $group = $this->api->create_group("PHPTest", "Test course", "Test course description.", ['course_id' => 7], 11, 12);

        $this->assertRequest('POST', self::ENDPOINT . 'issuer/groups');
        $this->assertSame([
            'group' => [
                'name' => 'PHPTest',
                'course_name' => 'Test course',
                'course_description' => 'Test course description.',
                'course_link' => null,
                'meta_data' => ['course_id' => 7],
                'certificate_design_id' => 11,
                'badge_design_id' => 12,
            ],
        ], $this->lastRequestJson());
        $this->assertEquals('PHPTest', $group->group->name);
    }

    public function testGetGroup(): void {
        $this->queueResponse(['group' => ['id' => 1, 'name' => 'PHPTest']]);

        $group = $this->api->get_group(1);

        $this->assertRequest('GET', self::ENDPOINT . 'issuer/groups/1');
        $this->assertEquals('PHPTest', $group->group->name);
    }

    public function testSearchGroups(): void {
        $this->queueResponse(['groups' => [['id' => 1]]]);

        $groups = $this->api->search_groups(null, ['course_id' => 7]);

        $this->assertRequest('POST', self::ENDPOINT . 'issuer/groups/search');
        $this->assertSame(['course_id' => 7], $this->lastRequestJson()['meta_data']);
        $this->assertEquals(1, $groups->groups[0]->id);
    }

    public function testUpdateGroupStripsEmptyKeys(): void {
        $this->queueResponse(['group' => ['id' => 1]]);

        $this->api->update_group(1, 'PHPTest2', null, null, null, 3);

        $this->assertRequest('PUT', self::ENDPOINT . 'issuer/groups/1');
        $this->assertSame(['group' => ['name' => 'PHPTest2', 'design_id' => 3]], $this->lastRequestJson());
    }

    public function testDeleteGroup(): void {
        $this->queueResponse(['group' => ['id' => 1, 'name' => 'PHPTest']]);

        $response = $this->api->delete_group(1);

        $this->assertRequest('DELETE', self::ENDPOINT . 'issuer/groups/1');
        $this->assertEquals('PHPTest', $response->group->name);
    }

    public function testGetDesigns(): void {
        $this->queueResponse(['designs' => [['id' => 3]]]);

        $designs = $this->api->get_designs(10, 2);

        $this->assertRequest('GET', self::ENDPOINT . 'issuer/all_designs?page_size=10&page=2');
        $this->assertIsInt($designs->designs[0]->id);
    }

    public function testRecipientSSOLink(): void {
        $this->queueResponse(['link' => 'https://www.credential.net/sso?a=1&jwt=token']);

        $redirect = $this->api->recipient_sso_link(10, null, null, true);

        $this->assertRequest('POST', self::ENDPOINT . 'sso/generate_link');
        $this->assertSame(['credential_id' => 10, 'wallet_view' => true], $this->lastRequestJson());
        $this->assertMatchesRegularExpression('/&jwt=/', $redirect->link);
    }

    public function testSendBatchRequests(): void {
        $this->queueResponse(['results' => []]);
        $requests = [
            ['method' => 'get', 'url' => 'credentials/10'],
            ['method' => 'get', 'url' => 'issuer/groups/1'],
        ];

        $this->api->send_batch_requests($requests);

        $this->assertRequest('POST', self::ENDPOINT . 'batch');
        $this->assertSame(['ops' => $requests, 'sequential' => true], $this->lastRequestJson());
    }

    public function testHttpErrorsAreThrown(): void {
        $this->queueResponse(['error' => 'Not found'], 404);

        $this->expectException(ClientException::class);

        $this->api->get_credential(404);
    }
}
