<?php

namespace Square\Devices;

use Square\Devices\Codes\CodesClient;
use Psr\Http\Client\ClientInterface;
use Square\Core\Client\RawClient;
use Square\Devices\Requests\ListDevicesRequest;
use Square\Core\Pagination\Pager;
use Square\Types\Device;
use Square\Core\Pagination\CursorPager;
use Square\Types\ListDevicesResponse;
use Square\Devices\Requests\GetDevicesRequest;
use Square\Types\GetDeviceResponse;
use Square\Exceptions\SquareException;
use Square\Exceptions\SquareApiException;
use Square\Core\Json\JsonApiRequest;
use Square\Environments;
use Square\Core\Client\HttpMethod;
use JsonException;
use Psr\Http\Client\ClientExceptionInterface;

class DevicesClient
{
    /**
     * @var CodesClient $codes
     */
    public CodesClient $codes;

    /**
     * @var array{
     *   baseUrl?: string,
     *   client?: ClientInterface,
     *   maxRetries?: int,
     *   timeout?: float,
     *   headers?: array<string, string>,
     * } $options @phpstan-ignore-next-line Property is used in endpoint methods via HttpEndpointGenerator
     */
    private array $options;

    /**
     * @var RawClient $client
     */
    private RawClient $client;

    /**
     * @param RawClient $client
     * @param ?array{
     *   baseUrl?: string,
     *   client?: ClientInterface,
     *   maxRetries?: int,
     *   timeout?: float,
     *   headers?: array<string, string>,
     * } $options
     */
    public function __construct(
        RawClient $client,
        ?array $options = null,
    ) {
        $this->client = $client;
        $this->options = $options ?? [];
        $this->codes = new CodesClient($this->client, $this->options);
    }

    /**
     * Lists POS devices associated with the merchant. With Square API version
     * 2026-12-16 or later, results include Android, iOS, Square Register, Square Terminal,
     * Square Handheld, Kiosk, and Solo Station devices, regardless of the running application.
     * Peripheral devices are excluded. A location filter matches a host's active application
     * session location, so hosts without a matching active application session are omitted from
     * location-filtered results. Earlier API versions return only Square Terminal
     * and Square Handheld devices running Terminal API.
     *
     * @param ListDevicesRequest $request
     * @param ?array{
     *   baseUrl?: string,
     *   maxRetries?: int,
     *   timeout?: float,
     *   headers?: array<string, string>,
     *   queryParameters?: array<string, mixed>,
     *   bodyProperties?: array<string, mixed>,
     * } $options
     * @return Pager<Device>
     */
    public function list(ListDevicesRequest $request = new ListDevicesRequest(), ?array $options = null): Pager
    {
        return new CursorPager(
            request: $request,
            getNextPage: fn (ListDevicesRequest $request) => $this->_list($request, $options),
            setCursor: function (ListDevicesRequest $request, ?string $cursor) {
                $request->setCursor($cursor);
            },
            /* @phpstan-ignore-next-line */
            getNextCursor: fn (ListDevicesResponse $response) => $response?->getCursor() ?? null,
            /* @phpstan-ignore-next-line */
            getItems: fn (ListDevicesResponse $response) => $response?->getDevices() ?? [],
        );
    }

    /**
     * Retrieves Device with the associated `device_id`.
     *
     * @param GetDevicesRequest $request
     * @param ?array{
     *   baseUrl?: string,
     *   maxRetries?: int,
     *   timeout?: float,
     *   headers?: array<string, string>,
     *   queryParameters?: array<string, mixed>,
     *   bodyProperties?: array<string, mixed>,
     * } $options
     * @return GetDeviceResponse
     * @throws SquareException
     * @throws SquareApiException
     */
    public function get(GetDevicesRequest $request, ?array $options = null): GetDeviceResponse
    {
        $options = array_merge($this->options, $options ?? []);
        try {
            $response = $this->client->sendRequest(
                new JsonApiRequest(
                    baseUrl: $options['baseUrl'] ?? $this->client->options['baseUrl'] ?? Environments::Production->value,
                    path: "v2/devices/{$request->getDeviceId()}",
                    method: HttpMethod::GET,
                ),
                $options,
            );
            $statusCode = $response->getStatusCode();
            if ($statusCode >= 200 && $statusCode < 400) {
                $json = $response->getBody()->getContents();
                return GetDeviceResponse::fromJson($json);
            }
        } catch (JsonException $e) {
            throw new SquareException(message: "Failed to deserialize response: {$e->getMessage()}", previous: $e);
        } catch (ClientExceptionInterface $e) {
            throw new SquareException(message: $e->getMessage(), previous: $e);
        }
        throw new SquareApiException(
            message: 'API request failed',
            statusCode: $statusCode,
            body: $response->getBody()->getContents(),
        );
    }

    /**
     * Lists POS devices associated with the merchant. With Square API version
     * 2026-12-16 or later, results include Android, iOS, Square Register, Square Terminal,
     * Square Handheld, Kiosk, and Solo Station devices, regardless of the running application.
     * Peripheral devices are excluded. A location filter matches a host's active application
     * session location, so hosts without a matching active application session are omitted from
     * location-filtered results. Earlier API versions return only Square Terminal
     * and Square Handheld devices running Terminal API.
     *
     * @param ListDevicesRequest $request
     * @param ?array{
     *   baseUrl?: string,
     *   maxRetries?: int,
     *   timeout?: float,
     *   headers?: array<string, string>,
     *   queryParameters?: array<string, mixed>,
     *   bodyProperties?: array<string, mixed>,
     * } $options
     * @return ListDevicesResponse
     * @throws SquareException
     * @throws SquareApiException
     */
    private function _list(ListDevicesRequest $request = new ListDevicesRequest(), ?array $options = null): ListDevicesResponse
    {
        $options = array_merge($this->options, $options ?? []);
        $query = [];
        if ($request->getCursor() != null) {
            $query['cursor'] = $request->getCursor();
        }
        if ($request->getSortOrder() != null) {
            $query['sort_order'] = $request->getSortOrder();
        }
        if ($request->getLimit() != null) {
            $query['limit'] = $request->getLimit();
        }
        if ($request->getLocationId() != null) {
            $query['location_id'] = $request->getLocationId();
        }
        try {
            $response = $this->client->sendRequest(
                new JsonApiRequest(
                    baseUrl: $options['baseUrl'] ?? $this->client->options['baseUrl'] ?? Environments::Production->value,
                    path: "v2/devices",
                    method: HttpMethod::GET,
                    query: $query,
                ),
                $options,
            );
            $statusCode = $response->getStatusCode();
            if ($statusCode >= 200 && $statusCode < 400) {
                $json = $response->getBody()->getContents();
                return ListDevicesResponse::fromJson($json);
            }
        } catch (JsonException $e) {
            throw new SquareException(message: "Failed to deserialize response: {$e->getMessage()}", previous: $e);
        } catch (ClientExceptionInterface $e) {
            throw new SquareException(message: $e->getMessage(), previous: $e);
        }
        throw new SquareApiException(
            message: 'API request failed',
            statusCode: $statusCode,
            body: $response->getBody()->getContents(),
        );
    }
}
