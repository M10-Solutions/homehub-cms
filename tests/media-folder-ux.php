<?php
/* Copyright (C) 2026 M10-Solutions
 * SPDX-License-Identifier: GPL-3.0-or-later */
require __DIR__.'/../src/lib/MediaLibrary.php';
require __DIR__.'/../src/lib/MediaRegistry.php';
$root=sys_get_temp_dir().'/hh-folder-'.bin2hex(random_bytes(8));
mkdir($root.'/a/sub',0755,true); mkdir($root.'/config');
file_put_contents($root.'/a/sub/x.txt','hello');
$m=new HomeHub\MediaLibrary($root); $r=new HomeHub\MediaRegistry($root.'/config');
$id=$r->register('a/sub/x.txt');
try {
 $r->relocateFolder('a','b',$m);
 if ($r->pathForId($id)!=='b/sub/x.txt' || !is_file($root.'/b/sub/x.txt')) throw new RuntimeException('ID/path mismatch');
 foreach (['b',''] as $folder) { $rejected=false; try {$m->deleteFolder($folder);} catch(RuntimeException $e){$rejected=true;} if(!$rejected) throw new RuntimeException('Unsafe deletion'); }
 $m->createFolder('empty'); $m->deleteFolder('empty'); if(is_dir($root.'/empty')) throw new RuntimeException('Deletion failed');
 echo "Media folder UX OK\n";
} finally { foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST) as $e) { if($e->isDir()) rmdir($e->getPathname()); else unlink($e->getPathname()); } rmdir($root); }
