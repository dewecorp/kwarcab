<?php
declare(strict_types=1);
require __DIR__ . '/config/database.php'; // load .env + return config array dibuang, ENV terisi
require __DIR__ . '/config/constants.php';
foreach (['Database','Session','Security','Validator','Helper','Auth','Router'] as $__c) require_once __DIR__ . "/core/{$__c}.php";
$APP = require __DIR__ . '/config/app.php';
if (($APP['env'] ?? 'production') === 'production') { @ini_set('display_errors', '0'); @ini_set('log_errors', '1'); }
Session::start();
Security::sendHeaders();
$__base = rtrim(parse_url(BASE_URL, PHP_URL_PATH) ?: '', '/');
$__ru = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($__base !== '' && $__ru === $__base . '/') { $qs = $_SERVER['QUERY_STRING'] ?? ''; header('Location: ' . $__base . ($qs !== '' ? '?' . $qs : ''), true, 301); exit; }
$__uri = Router::uri();
if (str_starts_with($__uri, '/install')) { require __DIR__ . '/install/index.php'; exit; }
try { $DB = Database::conn(); } catch (Throwable $e) { header('Location: '.BASE_URL.'/install'); exit; }
try { Auth::tryRemember($DB); } catch (Throwable) {}
Router::dispatch();
