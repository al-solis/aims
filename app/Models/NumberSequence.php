<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class NumberSequence extends Model
{
    protected $fillable = [
        'form_name',
        'prefix',
        'format_mask',
        'current_number',
        'padding',
        'form_code',
    ];

    /**
     * Generate the next formatted document number.
     */
    public function generateNextNumber()
    {
        $this->increment('current_number');
        $this->refresh();

        $mask = $this->format_mask;

        // Replace Date Tokens
        $mask = str_replace('MONTH', strtoupper(now()->format('F')), $mask); // February
        $mask = str_replace('Month', now()->format('F'), $mask);             // February
        $mask = str_replace('mm', now()->format('m'), $mask);                // 02
        $mask = str_replace('yyyy', now()->format('Y'), $mask);              // 2026
        $mask = str_replace('yy', now()->format('y'), $mask);                // 26

        // Replace Sequence Tokens (X or N)
        // Matches X, XX, XXX, etc., or N, NN, NNN
        $mask = preg_replace_callback('/X+|N+/', function ($matches) {
            $length = strlen($matches[0]);
            return str_pad($this->current_number, $length, '0', STR_PAD_LEFT);
        }, $mask);

        return $mask;
    }
}