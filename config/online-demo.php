<?php
return ['enabled'=>filter_var(env('ONLINE_DEMO',false),FILTER_VALIDATE_BOOLEAN)];
