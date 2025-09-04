<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Item;
use App\Models\PriceList;
use App\Models\Service;
use App\Models\ServiceType;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use App\Models\UserVoucher;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if (!$user) {
            abort(403);
        }

        $transactions = Transaction::with('status')
            ->where('member_id', $user->id)
            ->orderBy('created_at', 'DESC')
            ->orderBy('status_id', 'ASC')
            ->get();

        return view('member.transactions_history', compact('user', 'transactions'));
    }


    public function show(string|int $id)
    {
        $user = Auth::user();
        $transaction = Transaction::with('service_type')->findOrFail($id);

        $transactions = TransactionDetail::with([
            'price_list.item',
            'price_list.service',
            'price_list.category',
        ])->where('transaction_id', $id)->get();

        return view('member.detail', compact('user', 'transaction', 'transactions'));
    }

    public function create()
    {
        $user = Auth::user();
        $items = Item::all();
        $services = Service::all();
        $categories = Category::all();

        // Jika session transaksi ada, arahkan user ke halaman tambah isi transaksi
        if (session()->has('transaction')) {
            return redirect('member/transactions-tambah');
        }

        return view('member.transaction_input', compact('items', 'services', 'categories', 'user'));
    }

    public function tambah(Request $request)
    {
        $user = Auth::user();
        $items = Item::all();
        $categories = Category::all();
        $services = Service::all();
        $serviceTypes = ServiceType::all();

        $sessionTransaction = $request->session()->get('transaction', []);
        $memberIdSessionTransaction = $request->session()->get('memberIdTransaction');

        $totalPrice = 0;
        foreach ($sessionTransaction as $item) {
            $totalPrice += $item['subTotal'];
        }

        $vouchers = UserVoucher::where([
            'user_id' => $memberIdSessionTransaction ?? $user->id,
            'used' => 0,
        ])->get();

        return view('member.transaction_input', compact(
            'user',
            'items',
            'categories',
            'services',
            'serviceTypes',
            'sessionTransaction',
            'memberIdSessionTransaction',
            'totalPrice',
            'vouchers'
        ));
    }

    public function tambahKeSession(Request $request)
    {
        $request->validate([
            'member-id' => 'required|numeric',
            'item' => 'required|exists:items,id',
            'service' => 'required|exists:services,id',
            'category' => 'required|exists:categories,id',
            'quantity' => 'required|numeric|min:1',
        ]);

        // Ambil data item, service, dan kategori
        $item = Item::findOrFail($request->item);
        $service = Service::findOrFail($request->service);
        $category = Category::findOrFail($request->category);

        $quantity = $request->quantity;

        // Misal kamu punya tabel harga khusus (Price) yang menyimpan harga berdasarkan kombinasi item, service, category
        $priceRecord = PriceList::where('item_id', $item->id)
            ->where('service_id', $service->id)
            ->where('category_id', $category->id)
            ->first();

        if ($priceRecord) {
            $price = $priceRecord->price;
        } else {
            // Jika tidak ada harga khusus, fallback harga service saja (atau 0)
            $price = $service->price ?? 0;
        }

        $subTotal = $price * $quantity;

        // Siapkan data transaksi
        $data = [
            'itemId' => $item->id,
            'itemName' => $item->name,
            'serviceId' => $service->id,
            'serviceName' => $service->name,
            'categoryId' => $category->id,
            'categoryName' => $category->name,
            'quantity' => $quantity,
            'price' => $price,
            'subTotal' => $subTotal,
        ];

        // Ambil transaksi lama dari session
        $transactions = session()->get('transaction', []);
        $transactions[] = $data;

        // Simpan ke session
        session([
            'transaction' => $transactions,
            'memberIdTransaction' => $request->input('member-id'),
        ]);

        return redirect('member/transactions-tambah')->with('success', 'Pesanan berhasil ditambahkan ke daftar transaksi.');
    }


    public function hapusSession($index)
    {
        $transactions = session()->get('transaction', []); // sama dengan key yang di tambahKeSession

        if (isset($transactions[$index])) {
            unset($transactions[$index]);
            $transactions = array_values($transactions);
            session()->put('transaction', $transactions); // pastikan sama juga di sini
        }

        return redirect()->back()->with('success', 'Item berhasil dihapus dari transaksi.');
    }




    // public function store(Request $request)
    // {
    //     $request->validate([
    //         'item' => 'required|exists:items,id',
    //         'service' => 'required|exists:services,id',
    //         'category' => 'required|exists:categories,id',
    //         'quantity' => 'required|numeric|min:1',
    //     ]);

    //     $user = Auth::user();

    //     $transaction = Transaction::create([
    //         'member_id' => $user->id,
    //         'admin_id' => 1,
    //         'discount' => 0,
    //         'status_id' => 1,
    //         'total_price' => 0, // akan diupdate nanti jika perlu
    //     ]);

    //     TransactionDetail::create([
    //         'transaction_id' => $transaction->id,
    //         'item_id' => $request->item,
    //         'service_id' => $request->service,
    //         'category_id' => $request->category,
    //         'quantity' => $request->quantity,
    //     ]);

    //     return redirect('member.transactions.index')->with('success', 'Pesanan berhasil dibuat!');
    // }

    public function store(Request $request)
    {
        $request->validate([
            'payment-amount' => ['required', 'integer'],
            'upload_bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ]);

        DB::beginTransaction();

        try {
            $memberId = $request->session()->get('memberIdTransaction');
            $user = Auth::user();

            if (!$user || !$memberId) {
                abort(403);
            }

            $adminId = $user->id;
            $sessionTransaction = $request->session()->get('transaction');

            if (!$sessionTransaction || count($sessionTransaction) === 0) {
                return redirect()->back()->with('error', 'Tidak ada item dalam transaksi.');
            }

            // Hitung total harga dari detail item
            $totalPrice = 0;
            foreach ($sessionTransaction as $trs) {
                $totalPrice += $trs['subTotal'];
            }

            $discount = 0;
            $voucherId = $request->input('voucher');
            $serviceTypeId = $request->input('service_type_id') ?? 0;

            $cost = 0;

            // Jika ada voucher digunakan
            if (!empty($voucherId) && $voucherId != 0) {
                $userVoucher = UserVoucher::findOrFail($voucherId);

                if (!$userVoucher->voucher || $userVoucher->used) {
                    abort(400, 'Voucher tidak valid atau sudah digunakan.');
                }

                $discount = $userVoucher->voucher->discount_value;
                $totalPrice -= $discount;
                if ($totalPrice < 0) {
                    $totalPrice = 0;
                }

                // Tandai sebagai digunakan
                $userVoucher->used = true;
                $userVoucher->save();
            }

            // Jika ada service type non-reguler
            if (!empty($serviceTypeId) && $serviceTypeId != 0) {
                $serviceType = ServiceType::findOrFail($serviceTypeId);
                $cost = $serviceType->cost;
                $totalPrice += $cost;
            }

            // Cek pembayaran cukup
            $paymentAmount = $request->input('payment-amount');
            if ($paymentAmount < $totalPrice) {
                return redirect('member/transactions-create')
                    ->with('error', 'Pembayaran kurang');
            }

            // Upload bukti jika ada
            $buktiPath = null;
            if ($request->hasFile('upload_bukti')) {
                $file = $request->file('upload_bukti');
                $filename = time() . '_' . $file->getClientOriginalName();
                $destinationPath = public_path('uploads');
                $file->move($destinationPath, $filename);
                $buktiPath = 'uploads/' . $filename; // path relatif untuk disimpan ke database
            }


            // Simpan transaksi
            $transaction = Transaction::create([
                'status_id'       => 1,
                'member_id'       => $memberId,
                'admin_id'        => $adminId,
                'discount'        => $discount,
                'total'           => $totalPrice,
                'service_type_id' => $serviceTypeId,
                'service_cost'    => $cost,
                'payment_amount'  => $paymentAmount,
                'bukti_pembayaran' => $buktiPath,
                'metodepembayaran' => 'transfer'
            ]);

            // Simpan detail
            foreach ($sessionTransaction as $trs) {
                $priceList = PriceList::where([
                    'item_id'     => $trs['itemId'],
                    'category_id' => $trs['categoryId'],
                    'service_id'  => $trs['serviceId'],
                ])->firstOrFail();

                TransactionDetail::create([
                    'transaction_id' => $transaction->id,
                    'price_list_id'  => $priceList->id,
                    'quantity'       => $trs['quantity'],
                    'price'          => $priceList->price,
                    'sub_total'      => $trs['subTotal'],
                ]);
            }

            DB::table('stok')->decrement('stok', 1);

            // Tambah poin user
            $targetUser = User::findOrFail($memberId);
            $targetUser->increment('point');

            // Hapus session
            $request->session()->forget('transaction');
            $request->session()->forget('memberIdTransaction');

            DB::commit();

            return redirect('member/transactions-create')
                ->with('success', 'Transaksi berhasil disimpan')
                ->with('id_trs', $transaction->id);
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }
}
