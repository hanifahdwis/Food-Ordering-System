<?php

namespace App\Http\Controllers\Public;

use App\Enums\ReservationStatusEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\CartRequest;
use App\Http\Requests\CheckoutRequest;
use App\Models\CustomerOrder;
use App\Models\PromotionDiscount;
use App\Models\PromotionEvent;
use App\Models\Reservation;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\MenuService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function __construct(
        private readonly MenuService $menuService,
        private readonly CartService $cartService,
    ) {
    }

    public function home() : View
    {
        $menu = $this->menuService->getMenus();

        return view('public.home', compact('menu'));
    }




    /*
    *  Function to view menu file
    */
    public function menu() : View
    {
        $menu = $this->menuService->getMenus();

        $category = $this->menuService->getCategories();

        return view('public.menu', compact('menu', 'category'));
    }





    /*
    *  Function to view about file
    */
    public function about() : View
    {
        return view('public.about');
    }






    /*
    *  Function to view promotion file
    */
    public function promotion() : View
    {
        // Get current date
        $currentMonth = Carbon::now();

        // Get month before now
        $monthBefore = Carbon::now()->subMonth();

        // Get event available if user is within the event month and one month after even
        // Other than that the promotion is unavailable
        $promotion = PromotionEvent::where(function ($query) use ($currentMonth, $monthBefore) {
            $query->whereMonth('event_date', '=', $currentMonth)
                ->orWhereMonth('event_date', '=', $monthBefore);
        })->get();

        // Initialize as empty array to store coupon based on $promotion
        $coupon = [];

        foreach ($promotion as $event) {
            $eventCoupon = PromotionDiscount::where('event_id', $event->id)->get();
            $coupon[$event->id] = $eventCoupon;
        }

        $menu = $this->menuService->getPremiumMenus();

        return view('public.promotion', compact('promotion', 'coupon', 'menu'));
    }







    /*
    *  Function to view reservation file
    */
    public function reservation() : View
    {
        return view('public.reservation');
    }






    /*
    *  Function to search
    */
    public function search(Request $request) : View
    {
        $keyword = (string) $request->input('search');

        $menu = $this->menuService->search($keyword);

        $category = $this->menuService->getCategories();

        return view('public.menu', compact('menu', 'category', 'keyword'));
    }






    /*
    *  Cart: current content (used to render the drawer on every page)
    */
    public function cart() : JsonResponse
    {
        return response()->json($this->cartService->summary());
    }





    /*
    *  Cart: add an item
    */
    public function addToCart(CartRequest $request) : JsonResponse
    {
        $this->cartService->add($request->integer('menu_id'), $request->integer('quantity', 1));

        return response()->json($this->cartService->summary());
    }





    /*
    *  Cart: set the quantity of an item
    */
    public function updateCartItem(CartRequest $request, int $menuId) : JsonResponse
    {
        $this->cartService->updateQuantity($menuId, $request->integer('quantity'));

        return response()->json($this->cartService->summary());
    }





    /*
    *  Cart: remove an item
    */
    public function removeCartItem(CartRequest $request, int $menuId) : JsonResponse
    {
        $this->cartService->remove($menuId);

        return response()->json($this->cartService->summary());
    }





    /*
    *  Confirm order: turn the cart into an order
    */
    public function createOrder(CheckoutRequest $request, CheckoutService $checkout) : JsonResponse
    {
        // Validation is done by CheckoutRequest, business logic by CheckoutService
        $order = $checkout->checkout(
            $request->validated('table_number'),
            $request->validated('customer_contact')
        );

        return response()->json([
            'success-message' => 'Your order is being processed. Please wait 15 - 30 minutes for us to prepare your food.',
            'order' => $this->receipt($order),
            'cart' => $this->cartService->summary(),
        ]);
    }





    /*
    *  Build the data shown on the digital receipt
    */
    private function receipt(CustomerOrder $order) : array
    {
        return [
            'code' => strtoupper(substr($order->id, -8)),
            'table' => $order->diningTable->table_name,
            'status' => $order->order_status->value,
            'is_paid' => (bool) $order->isPaid,
            'total' => number_format((float) $order->order_total_price, 2, '.', ''),
            'estimate' => '15 - 30 minutes',
            'created_at' => $order->created_at->format('d M Y, H:i'),
            'items' => $order->customerOrderDetail->map(fn ($detail) => [
                'name' => $detail->foodMenu->name,
                'quantity' => $detail->quantity,
                'total_price' => number_format((float) $detail->total_price, 2, '.', ''),
            ])->values()->all(),
        ];
    }





    /*
    *  Function for reservation
    */
    public function makeReservation(Request $request) : RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'book_name' => 'required|max:255',
            'book_email' => 'required|email',
            'book_phone' => 'required|numeric',
            'guest_number' => 'required|numeric|min:2',
            'book_date' => 'required|date|after:today',
            'book_time' => 'required|date_format:H:i',
            'book_message' => 'max:999999'
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // Store reservation data
        $reservation = Reservation::create([
            'reservation_name' => $request->book_name,
            'reservation_email' => $request->book_email,
            'reservation_contact' => $request->book_phone,
            'reservation_attendees' => $request->guest_number,
            'reservation_date' => $request->book_date,
            'reservation_time' => $request->book_time,
            'reservation_message' => $request->book_message,
            'dining_table_id' => null,
            'reservation_status' => ReservationStatusEnum::Pending,
        ]);

        Log::info($reservation);

        return back()->with('success-message', 'We have received your reservation. We will process immediately and we will contact you as soon as possible. Thank you.');
    }
}