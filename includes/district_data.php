<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers.php';

/*
|--------------------------------------------------------------------------
| Districts: where farmers, stores, products and buyers are.
| The link to a district is what places a record on the 3D map.
|--------------------------------------------------------------------------
*/

function getAllDistricts()
{
    global $pdo;
    static $districts = null;

    if ($districts === null) {
        $districts = $pdo->query('SELECT id, name, old_name, division FROM districts ORDER BY name')->fetchAll();
    }

    return $districts;
}

// Finds the district named in free text: "Tejgaon, Dhaka" -> Dhaka's id.
// Returns null when the text names no district.
// When two are named, the last one wins: "Sherpur, Bogura" is in Bogura.
function findDistrictId($text)
{
    $id = null;
    $best = -1;

    foreach (getAllDistricts() as $district) {
        foreach ([$district['name'], $district['old_name']] as $name) {
            $at = $name !== null ? mb_strripos((string) $text, $name) : false;
            if ($at !== false && $at > $best) {
                $best = $at;
                $id = (int) $district['id'];
            }
        }
    }

    return $id;
}

// Returns the id when it is a real district, or null.
function validDistrictId($id)
{
    foreach (getAllDistricts() as $district) {
        if ((string) $district['id'] === (string) $id) {
            return (int) $district['id'];
        }
    }

    return null;
}

// <option> tags grouped by division, for a <select>.
function districtOptions($selected = '')
{
    $groups = [];
    foreach (getAllDistricts() as $district) {
        $groups[$district['division']][] = $district;
    }
    ksort($groups);

    $html = '';
    foreach ($groups as $division => $districts) {
        $html .= '<optgroup label="' . e($division) . ' division">';
        foreach ($districts as $d) {
            $html .= '<option value="' . (int) $d['id'] . '"'
                . ((string) $selected === (string) $d['id'] ? ' selected' : '') . '>' . e($d['name']) . '</option>';
        }
        $html .= '</optgroup>';
    }

    return $html;
}

// Suggestions for a free-text location field.
function districtDatalist($id)
{
    $html = '<datalist id="' . e($id) . '">';
    foreach (getAllDistricts() as $d) {
        $html .= '<option value="' . e($d['name']) . '">';
    }

    return $html . '</datalist>';
}
