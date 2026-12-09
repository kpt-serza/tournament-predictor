<?php
require __DIR__.'/../src/scoring.php';
require __DIR__.'/../src/security.php';
function check($condition,string $message): void { if (!$condition) throw new RuntimeException($message); }
foreach ([[2,1,2,1,5],[1,1,2,2,2],[3,0,3,1,3],[2,0,3,1,1],[0,2,1,3,1],[0,2,2,1,0],[1,1,null,null,0]] as [$a,$b,$x,$y,$n]) check(spoctiBody($a,$b,$x,$y)===$n,'scoring');
check(int_value('0',0,99)===0,'zero'); check(int_value('-1',0,99)===null,'negative'); check(int_value(['1'])===null,'array'); check(int_value('100',0,99)===null,'range');
check(valid_password(str_repeat('x',12)),'password'); check(!valid_password('short'),'short'); check(!valid_password(str_repeat('x',73)),'long');
check(match_date('2027-01-01T10:00')==='2027-01-01 10:00:00','date'); check(match_date('2027-02-30T10:00')===null,'invalid date');
check(h('<script>')==='&lt;script&gt;','escape'); echo "Unit checks passed.\n";
