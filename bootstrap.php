<?php
$edu = new Edu();
$res = $edu->getActive();
$data = $res->fetch_object();
$_SESSION["sess_edu_id"] = $data->edu_id;
$_SESSION["sess_edu"] = $data->edu;

$budget = new Budget();
$resbudget = $budget->get();
$databudget = $resbudget->fetch_object();
$_SESSION["sess_budget_id"] = $databudget->budget_id;
$_SESSION["sess_budget"] = $databudget->budget;

$item = new Item();
$pa_id = $item->get_PA();
$_SESSION["sess_pa_id"] =  !$pa_id ? 0 : $pa_id;
