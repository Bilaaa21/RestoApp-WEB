<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\Menu;
use App\Models\KategoriMenu;
use App\Models\Karyawan;
use App\Models\User;
use App\Models\Pesanan;
use App\Models\Payment;
use Carbon\Carbon;

class OwnerController extends Controller
{
    public function __construct()
    {
        // Role check will be in each method or via middleware
    }

    private function checkOwner()
    {
        /** @var User $user */
        $user = Auth::user();
        if (!$user->isOwner()) {
            abort(403, 'Unauthorized.');
        }
    }

    // ─── Dashboard ──────────────────────────────────────────────
    public function index()
    {
        $this->checkOwner();
        return view('dashboard.owner');
    }

    // ─── Menu CRUD ──────────────────────────────────────────────
    public function menus()
    {
        $this->checkOwner();
        $menus = Menu::with('kategori')->get();
        $categories = KategoriMenu::all();
        return view('dashboard.owner-menus', compact('menus', 'categories'));
    }

    public function storeMenu(Request $request)
    {
        $this->checkOwner();
        $request->validate([
            'kategori_id' => 'required|exists:kategori_menu,id',
            'nama_menu'   => 'required|string|max:100',
            'harga'       => 'required|numeric|min:0',
            'aktif'       => 'nullable|boolean',
        ]);

        Menu::create([
            'kategori_id' => $request->kategori_id,
            'nama_menu'   => $request->nama_menu,
            'harga'       => $request->harga,
            'aktif'       => $request->has('aktif') ? true : true,
        ]);

        return redirect()->route('owner.menus')->with('success', 'Menu berhasil ditambahkan.');
    }

    public function updateMenu(Request $request, $id)
    {
        $this->checkOwner();
        $request->validate([
            'kategori_id' => 'required|exists:kategori_menu,id',
            'nama_menu'   => 'required|string|max:100',
            'harga'       => 'required|numeric|min:0',
        ]);

        $menu = Menu::findOrFail($id);
        $menu->update([
            'kategori_id' => $request->kategori_id,
            'nama_menu'   => $request->nama_menu,
            'harga'       => $request->harga,
            'aktif'       => $request->has('aktif'),
        ]);

        return redirect()->route('owner.menus')->with('success', 'Menu berhasil diperbarui.');
    }

    public function deleteMenu($id)
    {
        $this->checkOwner();
        $menu = Menu::findOrFail($id);
        $menu->delete();
        return redirect()->route('owner.menus')->with('success', 'Menu berhasil dihapus.');
    }

    // ─── Category CRUD ──────────────────────────────────────────
    public function categories()
    {
        $this->checkOwner();
        $categories = KategoriMenu::withCount('menu')->get();
        return view('dashboard.owner-categories', compact('categories'));
    }

    public function storeCategory(Request $request)
    {
        $this->checkOwner();
        $request->validate([
            'nama_kategori' => 'required|string|max:50',
        ]);

        KategoriMenu::create(['nama_kategori' => $request->nama_kategori]);
        return redirect()->route('owner.categories')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function updateCategory(Request $request, $id)
    {
        $this->checkOwner();
        $request->validate([
            'nama_kategori' => 'required|string|max:50',
        ]);

        $category = KategoriMenu::findOrFail($id);
        $category->update(['nama_kategori' => $request->nama_kategori]);
        return redirect()->route('owner.categories')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function deleteCategory($id)
    {
        $this->checkOwner();
        $category = KategoriMenu::findOrFail($id);

        if ($category->menu()->count() > 0) {
            return redirect()->route('owner.categories')->with('error', 'Tidak dapat menghapus kategori yang masih memiliki menu.');
        }

        $category->delete();
        return redirect()->route('owner.categories')->with('success', 'Kategori berhasil dihapus.');
    }

    // ─── Staff CRUD ─────────────────────────────────────────────
    public function staff()
    {
        $this->checkOwner();
        $staffList = Karyawan::with('user')->get();
        return view('dashboard.owner-staff', compact('staffList'));
    }

    public function storeStaff(Request $request)
    {
        $this->checkOwner();
        $request->validate([
            'nama'     => 'required|string|max:100',
            'jabatan'  => 'required|in:chef,pelayan,kasir,owner',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        // Create user account
        $user = User::create([
            'name'     => $request->nama,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // Create karyawan record
        Karyawan::create([
            'user_id' => $user->id,
            'nama'    => $request->nama,
            'jabatan' => $request->jabatan,
            'aktif'   => true,
        ]);

        return redirect()->route('owner.staff')->with('success', 'Staff berhasil ditambahkan.');
    }

    public function updateStaff(Request $request, $id)
    {
        $this->checkOwner();
        $karyawan = Karyawan::findOrFail($id);

        $request->validate([
            'nama'    => 'required|string|max:100',
            'jabatan' => 'required|in:chef,pelayan,kasir,owner',
            'email'   => 'required|email|unique:users,email,' . ($karyawan->user_id ?? 'null'),
        ]);

        $karyawan->update([
            'nama'    => $request->nama,
            'jabatan' => $request->jabatan,
        ]);

        // Update user account if exists
        if ($karyawan->user) {
            $karyawan->user->update([
                'name'  => $request->nama,
                'email' => $request->email,
            ]);

            if ($request->filled('password')) {
                $karyawan->user->update([
                    'password' => Hash::make($request->password),
                ]);
            }
        }

        return redirect()->route('owner.staff')->with('success', 'Staff berhasil diperbarui.');
    }

    public function deleteStaff($id)
    {
        $this->checkOwner();
        $karyawan = Karyawan::findOrFail($id);

        // Delete associated user
        if ($karyawan->user) {
            $karyawan->user->delete();
        }

        $karyawan->delete();
        return redirect()->route('owner.staff')->with('success', 'Staff berhasil dihapus.');
    }

    // ─── Reports ────────────────────────────────────────────────
    public function reports(Request $request)
    {
        $this->checkOwner();

        $period = $request->query('period', 'daily');
        $date = $request->query('date', Carbon::today()->format('Y-m-d'));

        if ($period === 'daily') {
            $orders = Pesanan::with(['detailPesanan.menu', 'meja', 'pembayaran'])
                ->whereDate('waktu_pesan', $date)
                ->orderBy('waktu_pesan', 'desc')
                ->get();

            $totalRevenue = $orders->where('status', 'paid')->sum('total_harga');
            $totalOrders = $orders->count();
            $paidOrders = $orders->where('status', 'paid')->count();
        } else {
            $month = $request->query('month', Carbon::today()->format('Y-m'));
            $orders = Pesanan::with(['detailPesanan.menu', 'meja', 'pembayaran'])
                ->whereYear('waktu_pesan', substr($month, 0, 4))
                ->whereMonth('waktu_pesan', substr($month, 5, 2))
                ->orderBy('waktu_pesan', 'desc')
                ->get();

            $totalRevenue = $orders->where('status', 'paid')->sum('total_harga');
            $totalOrders = $orders->count();
            $paidOrders = $orders->where('status', 'paid')->count();
        }

        return view('dashboard.owner-reports', compact('orders', 'totalRevenue', 'totalOrders', 'paidOrders', 'period', 'date'));
    }
}
