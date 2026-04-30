<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\error;

class TransactionController extends Controller
{
    public function index() {
        $transactions = Transaction::with('user', 'book')->get();

        if ($transactions->isEmpty()) {
        return response()->json([
            "success" => true,
            "message" => "Resource data not found!"
        ], 200);
    }
        
    return response()->json([
        "success" => true,
        "message" => "Get All Resources",
        "data" => $transactions
    ], 200);
    }

    public function store (Request $request) {
        // 1. Validator dan Cek Validator
        $validator = Validator::make($request->all(), [
            'book_id' => 'required|exists:books,id',
            'quantity' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'data' => $validator->errors()
            ], 422);
        }

        // 2. Generate Order Number (Harus Unique) | ORD
        $uniqueCode = "ORD-" . strtoupper(uniqid());

        // 3. Ambil User yang sedang Login & Cek Login (apakah ada data user)
        $user = auth('api')->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized!'
            ], 401);
        }

        // 4. Mencari Data buku dari Request
        $book = Book::find($request->book_id);

        // 5. Cek Stock Buku
        if ($book->stock < $request->quantity) {
            return response()->json([
                'success' => false,
                'message' => 'Stok barang tidak cukup!'
            ], 400);
        }

        // 6. Hitung Total Harga = Price * Quantity
        $totalAmount = $book->price * $request->quantity;

        // 7. Kurangi Stock Buku (update)
        $book->stock -= $request->quantity;
        $book->save();  

        // 8. Simpan Data Transaksi
        $transactions = Transaction::create([
            'order_number' => $uniqueCode,
            'customer_id' => $user->id, 
            'book_id' => $request->book_id,
            'quantity' => $request->quantity,
            'total_amount' => $totalAmount
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Transaction Created Successfully!',
            'data' => $transactions
        ], 201);
    }

    public function show($id) {
    $transactions = Transaction::with('user', 'book')->find($id);

    if (!$transactions) {
        return response()->json([
            'success' => false,
            'message' => 'Data not found',
        ], 404);
    }

    return response()->json([
        'success' => true,
        'data' => $transactions
    ]);
    }

    public function update(Request $request, $id) {
    $transaction = Transaction::find($id);

    if (!$transaction) {
        return response()->json([
            'success' => false,
            'message' => 'Data not found'
        ], 404);
    }

    // validasi
    $request->validate([
        'quantity' => 'required|integer|min:1'
    ]);

    $book = Book::find($transaction->book_id);

    if (!$book) {
        return response()->json([
            'success' => false,
            'message' => 'Book not found'
        ], 404);
    }

    $quantity = (int) $request->quantity;

    // 🔥 hitung ulang total
    $totalAmount = $book->price * $quantity;

    // 🔥 update data
    $transaction->update([
        'quantity' => $quantity,
        'total_amount' => $totalAmount
    ]);

    return response()->json([
        'success' => true,
        'message' => 'Updated successfully',
        'data' => $transaction
    ]);
}

    public function destroy($id) {
    $transaction = Transaction::find($id);

    if (!$transaction) {
        return response()->json([
            'success' => false,
            'message' => 'Data not found'
        ], 404);
    }

    $transaction->delete();

    return response()->json([
        'success' => true,
        'message' => 'Deleted successfully'
    ]);
    }
}
