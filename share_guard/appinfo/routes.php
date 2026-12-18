<?php
return [
	'routes' => [
		['name' => 'api#get', 'url' => '/api/v1/{token}', 'verb' => 'GET'],
		['name' => 'api#set', 'url' => '/api/v1/{token}', 'verb' => 'POST'],
	],
];
