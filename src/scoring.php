<?php
// The original active leaderboard scoring: exact 5, correct draw 2,
// correct winner and one exact score 3, correct winner 1, otherwise 0.
function spoctiBody($tipA,$tipB,$realA,$realB): int {
    if ($realA===null||$realB===null) return 0;
    $a=(int)$tipA; $b=(int)$tipB; $x=(int)$realA; $y=(int)$realB;
    if($a===$x && $b===$y) return 5;
    if(($a<=>$b)!==($x<=>$y)) return 0;
    if($a===$b) return 2;
    return ($a===$x||$b===$y)?3:1;
}
