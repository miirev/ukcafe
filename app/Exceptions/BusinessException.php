<?php

namespace App\Exceptions;

use Illuminate\Http\Request;
use RuntimeException;

/** Pelanggaran aturan bisnis (stok kurang, status loncat, dst). */
class BusinessException extends RuntimeException
{
    public function __construct(string $message, public int $status = 422, public array $data = [])
    {
        parent::__construct($message);
    }

    public function render(Request $request)
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['message' => $this->getMessage()] + $this->data, $this->status);
        }

        return back()->withInput()->with('error', $this->getMessage())->with('detail', $this->data);
    }
}
