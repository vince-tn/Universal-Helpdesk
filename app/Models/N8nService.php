<?php

namespace App\Models;

use App\Libraries\Guardrails;
use App\Models\DepartmentModel;
use App\Libraries\KnowledgeBase;
use App\Libraries\RoutingDirectory;
use Config\N8n;

class N8nService
{
    protected N8n $config;
    protected \CodeIgniter\HTTP\CURLRequest $client;

    public function __construct()
    {
        $this->config = new N8n();

        $this->client = \Config\Services::curlrequest([], null, null, false);
    }

    public function classify(array $submission, string $priorContext = '', bool $localOnly = false): ?array
    {
        $department = (string) ($submission['Submitting Department'] ?? '');
        $request    = (string) ($submission['Request'] ?? '');
        $knowledge  = (new KnowledgeBase())->forRequester(self::companyOf((string) ($submission['Requester Email'] ?? '')));
        $articles   = $knowledge->relevant($department, $request);
        $routing    = new RoutingDirectory();
        $options    = $routing->shortlist($request, $department, (string) ($submission['Submitting Role'] ?? ''));
        $options    = count($options) > 1 ? $options : [];

        $item = $this->post($this->config->webhookUrl, $submission + [

            'allow_escalation' => $this->cloudFor($department, $localOnly) ? 'Yes' : 'No',
            'prior_context'    => $priorContext,
            'dept_context'     => $knowledge->context($articles),
            'dept_guardrails'  => (new Guardrails())->instructions($department),
            'routing_prompt'   => $options === [] ? '' : $routing->prompt($request, $options),
        ]);

        if ($item === null) {
            return null;
        }

        if (! isset($item['output']) || ! is_array($item['output'])) {
            log_message('error', 'n8n classify response had no output object');

            return null;
        }

        return [
            'output'    => $item['output'],
            'ai_source' => (string) ($item['ai_source'] ?? 'Local'),
            'articles'  => $articles,
            'routing'   => $options,
        ];
    }

    public function chat(array $payload): ?array
    {
        $localOnly = ! empty($payload['local_only']);
        $email     = (string) ($payload['requester_email'] ?? '');
        unset($payload['local_only'], $payload['requester_email']);

        $ticket     = $payload['ticket'] ?? [];
        $department = (string) (($ticket['responsible_department'] ?? '') ?: ($ticket['submitting_department'] ?? ''));

        $payload['prefer_cloud'] = $this->cloudFor($department, $localOnly) ? 'Yes' : 'No';
        $knowledge  = (new KnowledgeBase())->forRequester(self::companyOf($email));
        $question   = trim(($ticket['request_body'] ?? '') . ' ' . ($payload['message'] ?? ''));

        $articles = $knowledge->relevant($department, $question);

        $payload['dept_context']    = $knowledge->context($articles);
        $payload['dept_guardrails'] = (new Guardrails())->instructions($department);

        $item = $this->post($this->config->chatWebhookUrl, $payload);

        if ($item === null) {
            return null;
        }

        $reply = trim((string) ($item['reply'] ?? ''));

        if ($reply === '') {
            log_message('error', 'n8n chat response had no reply');

            return null;
        }

        return [
            'reply'            => $reply,
            'intent'           => (string) ($item['intent'] ?? 'NEW_INFO'),
            'resolution_state' => (string) ($item['resolution_state'] ?? 'OPEN'),
            'can_self_serve'   => (string) ($item['can_self_serve'] ?? 'No'),

            'confidence'       => (string) ($item['confidence'] ?? 'medium'),
            'ai_source'        => (string) ($item['ai_source'] ?? 'Local'),
            'actions'          => is_array($item['actions'] ?? null) ? $item['actions'] : [],
            'matched_article'  => (string) ($item['matched_article'] ?? ''),
            'matched_prior'    => (string) ($item['matched_prior'] ?? ''),
            'articles'         => $articles,
        ];
    }

    public static function companyOf(string $email): string
    {
        $email = strtolower(trim($email));

        if ($email === '') {
            return '';
        }

        try {
            $user = (new \App\Models\UserModel())->findByEmail($email);
        } catch (\Throwable $e) {
            return '';
        }

        return trim((string) ($user['company'] ?? ''));
    }

    public function cloudAllowed(string $department): bool
    {
        if (! $this->config->cloudEnabled()) {
            return false;
        }

        try {
            return (new DepartmentModel())->allowsCloud($department);
        } catch (\Throwable $e) {
            log_message('error', 'Could not read the cloud setting for {dept}, keeping it local: {message}', [
                'dept'    => $department,
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    // department switch first, then confidential tickets stay on the local model
    private function cloudFor(string $department, bool $localOnly): bool
    {
        return $this->cloudAllowed($department) && ! ($localOnly && $this->config->confidentialLocalOnly());
    }

    private function post(string $url, array $payload): ?array
    {
        try {
            $response = $this->client->post($url, [
                'json'            => $payload,
                'timeout'         => $this->config->timeout,
                'connect_timeout' => 10,
                'http_errors'     => false,
            ]);
        } catch (\Throwable $e) {

            log_message('error', 'n8n request to {url} failed: {message}', [
                'url'     => $url,
                'message' => $e->getMessage(),
            ]);

            return null;
        }

        if ($response->getStatusCode() !== 200) {
            log_message('error', 'n8n {url} returned HTTP {code}: {body}', [
                'url'  => $url,
                'code' => $response->getStatusCode(),
                'body' => substr((string) $response->getBody(), 0, 500),
            ]);

            return null;
        }

        $body = json_decode((string) $response->getBody(), true);

        $item = match (true) {
            ! is_array($body)      => null,
            array_is_list($body)   => is_array($body[0] ?? null) ? $body[0] : null,
            default                => $body,
        };

        if ($item === null) {
            log_message('error', 'n8n {url} returned an unreadable body: {body}', [
                'url'  => $url,
                'body' => substr((string) $response->getBody(), 0, 500),
            ]);
        }

        return $item;
    }
}
