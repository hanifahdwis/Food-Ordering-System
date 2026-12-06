<?php

namespace App\Http\Controllers\Staff\Order;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Models\CustomerOrder;
use App\Models\DiningTable;
use App\Models\RestaurantItem;
use App\Services\StaffOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly StaffOrderService $orders)
    {
    }

    /*
    *  Order queue: orders that are still being prepared, shown as cards
    */
    public function index() : View
    {
        return view('company.staff.order.index', [
            'customerOrder' => $this->orders->activeQueue(),
            'summary' => $this->orders->summary(),
        ]);
    }





    /*
    *  Funtion to view create file
    */
    public function create() : View
    {
        $table = DiningTable::paginate(10);

        return view('company.staff.order.create', ['diningTable' => $table]);
    }





    /*
    *  Function to store data of dining table number
    */
    public function store(Request $request) : RedirectResponse
    {
        $validator = Validator::make($request->only('table_number'), [
            'table_number' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // Retrieve a submitted input of table_number
        $validated = $validator->safe()->only('table_number');

        $tableName = 'Dining Table';

        // Get dining table
        $diningTable = RestaurantItem::where('item_name', 'like', $tableName)->first();

        // Get quantity
        $tableQuantity = $diningTable->quantity;

        // Get number of table no. registered
        $tableRegistered = DiningTable::count();

        // Check if all dining table is registered or not
        if ($tableRegistered > $tableQuantity) {
            return back()->withErrors([
                'validation-error-message' => 'Semua meja sudah terdaftar. Jumlah meja tidak boleh melebihi stok meja restoran.'
            ])->withInput();
        }

        // Check if table_name already exists
        $exists = DiningTable::where('table_name', $validated)->first();

        if ($exists) {
            return back()->withErrors([
                'validation-error-message' => 'Nomor meja sudah terdaftar. Silakan masukkan nomor lain.'
            ])->withInput();
        }

        $created = DiningTable::create([
            'table_name' => $validated['table_number'],
            'isOccupied' => false,
        ]);

        Log::info($created);

        return back()->with('success-message', 'Nomor meja berhasil didaftarkan.');
    }





    /*
    *  Change the status of one order (e.g. "Tandai Selesai").
    *  Answers JSON for fetch() requests and redirects for a normal form post.
    */
    public function updateStatus(UpdateOrderStatusRequest $request, CustomerOrder $order) : JsonResponse|RedirectResponse
    {
        $order = $this->orders->changeStatus($order, $request->status());

        $message = "Pesanan meja {$order->diningTable?->table_name} ditandai {$order->order_status->label()}.";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'order' => [
                    'id' => $order->id,
                    'status' => $order->order_status->value,
                    'status_label' => $order->order_status->label(),
                ],
                'summary' => $this->orders->summary(),
            ]);
        }

        return back()->with('success-message', $message);
    }
}