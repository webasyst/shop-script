<?php

class shopLoginCustomerTokenAction extends waLoginAction
{
    protected $state = '';
    protected $return_url = '';
    protected $customer_token = '';

    public function execute()
    {
        if (waRequest::param('storefront_mode') !== 'storefront_api') {
            throw new waException(_w('Not found'), 404);
        }
        wa()->getResponse()->setTitle(_w('Login'));
        $this->setLayout(new shopFrontendLayout());
        $this->setTemplate('login/LoginCustomerToken.html', true);

        $this->customer_token = (string) waRequest::request('customer_token', '', waRequest::TYPE_STRING_TRIM);
        $this->state = (string) waRequest::request('state', '', waRequest::TYPE_STRING_TRIM);
        $this->return_url = (string) waRequest::request('redirect_uri', '', waRequest::TYPE_STRING_TRIM);

        if (!$this->customer_token || !shopApiCart::isValidToken($this->customer_token)) {
            $this->showError(_w('Invalid customer token.'), 400);
            return;
        }

        if (waRequest::get('status') === 'ok' && (new shopCustomerTokenModel())->getAuthorizedContactId($this->customer_token)) {
            $this->assign('auth_status', 'ok');
            return;
        }

        try {
            $this->checkAuthConfig();
        } catch (waException $e) {
            if ($e->getCode() == 404) {
                $this->showError($e->getMessage(), 404);
                return;
            }
            throw $e;
        }

        if (waRequest::getMethod() == 'get') {
            $this->assign('remember', waRequest::cookie('remember', 1));
        }

        $this->checkXMLHttpRequest();

        if ($this->getRequest()->post()) {
            $this->tryAuth();
        }
    }

    protected function afterAuth()
    {
        $contact_id = (int) $this->getUser()->getId();
        if (!$contact_id) {
            throw new waException(_w('Unable to authorize the customer.'));
        }

        $token_model = new shopCustomerTokenModel();
        $existing = $token_model->getById($this->customer_token);
        if ($existing && (int) $existing['contact_id'] !== $contact_id) {
            throw new waException(_w('This customer token is already linked to another customer.'));
        }

        $token_model->bindToContact($this->customer_token, $contact_id);

        $this->redirect($this->getSuccessRedirectUrl());
    }

    protected function getLoginUrl()
    {
        return $this->getConfig()->getCurrentUrl();
    }

    protected function getSuccessRedirectUrl(): string
    {
        if ($this->return_url === '' || !$this->isAllowedRedirectUrl($this->return_url)) {
            return $this->appendQueryParams($this->getLoginUrl(), ['status' => 'ok']);
        }

        $params = ['status' => 'ok'];
        if ($this->state !== '') {
            $params['state'] = $this->state;
        }

        return $this->appendQueryParams($this->return_url, $params);
    }

    protected function appendQueryParams(string $url, array $params): string
    {
        $fragment = '';
        if (($pos = strpos($url, '#')) !== false) {
            $fragment = substr($url, $pos);
            $url = substr($url, 0, $pos);
        }
        $separator = strpos($url, '?') === false ? '?' : '&';

        return $url.$separator.http_build_query($params).$fragment;
    }

    protected function isAllowedRedirectUrl(string $url): bool
    {
        $url = trim($url);

        if (empty($url) || preg_match('/[\x00-\x1F\x7F]/', $url) || !preg_match('~^([a-z][a-z0-9+.-]*)://~i', $url, $match)) {
            return false;
        }

        $scheme = strtolower($match[1]);
        if (in_array($scheme, ['javascript', 'data', 'vbscript'], true)) {
            return false;
        } elseif (in_array($scheme, ['http', 'https'], true)) {
            $host = parse_url($url, PHP_URL_HOST);
            $site_host = parse_url($this->getConfig()->getHostUrl(), PHP_URL_HOST);
            return $host && $site_host && strcasecmp($host, $site_host) === 0;
        }

        return true;
    }

    protected function showError(string $message, int $code)
    {
        $this->is_relative = false;
        $this->setThemeTemplate('error.html');
        $this->view->assign([
            'error_code' => $code,
            'error_message' => $message,
        ]);
        wa()->getResponse()->setStatus($code);
    }
}
