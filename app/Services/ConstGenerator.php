<?php 
namespace App\Services;

class ConstGenerator
{
    protected $fillable = [

        'name',
        'description',
        'usagepolicy',
        'price',
        'onlinereserveenabled',
        'freeperpersonfeenumberofpeople',
        'suggestedpeople',
        'perpersonfee',
        'giftedballs'
    ];
    
    public function generateConstants()
    {
        foreach ($this->fillable as $field) {
            $constantName = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '_', $field));
            echo "const FIELD_{$constantName} = '{$field}';\n";
        }
        echo ' protected $fillable = ['."\n";
        foreach ($this->fillable as $field) {
            $constantName = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '_', $field));
            echo "self::FIELD_{$constantName},\n";
        }

        echo '];';
    }
}