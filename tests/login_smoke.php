<?php
// HTTP regression test against the running Apache container and seeded accounts.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

function check(bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function requestPage(string $path, array &$cookies, ?array $form = null): array {
    $headers = [];
    if ($cookies) {
        $pairs = [];
        foreach ($cookies as $name => $value) {
            $pairs[] = $name . '=' . $value;
        }
        $headers[] = 'Cookie: ' . implode('; ', $pairs);
    }
    if ($form !== null) {
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
    }
    $context = stream_context_create(['http' => [
        'method' => $form === null ? 'GET' : 'POST',
        'header' => implode("\r\n", $headers),
        'content' => $form === null ? '' : http_build_query($form),
        'follow_location' => 0,
        'ignore_errors' => true,
        'timeout' => 10,
    ]]);
    $body = file_get_contents('http://127.0.0.1' . $path, false, $context);
    check($body !== false, 'Request failed: ' . $path);
    $responseHeaders = $http_response_header;
    preg_match('/\s(\d{3})\s/', $responseHeaders[0], $match);
    $status = (int) $match[1];
    $location = '';
    foreach ($responseHeaders as $header) {
        if (preg_match('/^Set-Cookie:\s*([^=]+)=([^;]*)/i', $header, $match)) {
            $cookies[$match[1]] = $match[2];
        }
        if (preg_match('/^Location:\s*(.*)/i', $header, $match)) {
            $location = trim($match[1]);
        }
    }
    check(!preg_match('/Warning:|Fatal error:|Notice:/i', strip_tags($body)),
        'PHP error in response: ' . $path);
    return ['status' => $status, 'location' => $location, 'body' => $body];
}

try {
    $cases = [
        ['librarian', 'admin', 'admin', 'display_student_info.php'],
        ['student', 'naufal', 'naufal', 'my_issued_books.php'],
        ['student', 'test', 'test', 'my_issued_books.php'],
    ];
    foreach ($cases as [$role, $username, $password, $destination]) {
        $cookies = [];
        $target = '/' . $role . '/' . $destination;
        $login = '/' . $role . '/login.php';
        $response = requestPage($target, $cookies);
        check($response['status'] === 302 && $response['location'] === 'login.php',
            'Anonymous access was not redirected: ' . $role);
        $response = requestPage($login, $cookies);
        check($response['status'] === 200 && !empty($cookies), 'Login did not set session cookie');
        foreach ([$username, "' OR 1=1 -- "] as $invalidUsername) {
            $response = requestPage($login, $cookies, [
                'username' => $invalidUsername, 'password' => 'incorrect-password-for-smoke-test',
            ]);
            check($response['status'] === 200 && str_contains($response['body'], 'Invalid'),
                'Invalid credentials were not rejected');
        }
        // Omit submit1 to also check submitting a form with Enter.
        $response = requestPage($login, $cookies, ['username' => $username, 'password' => $password]);
        check($response['status'] === 302 && $response['location'] === $destination,
            'Valid login did not redirect: ' . $role . '/' . $username);
        for ($request = 0; $request < 2; $request++) {
            $response = requestPage($target, $cookies);
            check($response['status'] === 200, 'Session was not retained after redirect or refresh');
        }
        $response = requestPage('/' . $role . '/logout.php', $cookies);
        check($response['status'] === 302 && $response['location'] === 'login.php',
            'Logout did not redirect');
        $response = requestPage($target, $cookies);
        check($response['status'] === 302, 'Logout did not revoke access');
        echo 'PASS: ' . $role . '/' . $username . ' login, session, refresh, rejection, logout' . PHP_EOL;
    }
} catch (Throwable $error) {
    fwrite(STDERR, 'FAIL: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
