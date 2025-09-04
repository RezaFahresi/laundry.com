@extends('member.template.main')

@section('css')
    <link href="{{ asset('vendor/datatables-bs4/css/dataTables.bootstrap4.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/datatables-responsive/css/responsive.bootstrap4.min.css') }}" rel="stylesheet">
    <style>
        #map {
            height: 400px;
            width: 100%;
        }
    </style>
@endsection

@section('main-content')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0 text-dark">Tambah Pesanan</h1>
            </div>
        </div>
    </div>
</div>

<div class="content">
    <div class="container-fluid">
        <div class="row">
            @foreach (['error', 'warning', 'success'] as $msg)
                @if (session($msg))
                    <div class="col-12">
                        <div class="alert alert-{{ $msg }} alert-dismissible fade show" role="alert">
                            {{ session($msg) }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    </div>
                @endif
            @endforeach

            <!-- KIRI: FORM TAMBAH PESANAN -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Tambah Pesanan</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ url('member/transactions-tambah-session') }}" method="post">
                            @csrf
                            <input type="hidden" id="id-member" name="member-id"
                                   value="{{ $memberIdSessionTransaction ?? Auth::user()->id }}">

                            <!-- Barang -->
                            <div class="form-group">
                                <label for="barang">Barang</label>
                                <select class="form-control" id="barang" name="item">
                                    @foreach ($items as $item)
                                        <option value="{{ $item->id }}">{{ $item->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Servis -->
                            <div class="form-group">
                                <label for="servis">Servis</label>
                                <select class="form-control" id="servis" name="service">
                                    @foreach ($services as $service)
                                        <option value="{{ $service->id }}">{{ $service->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Kategori -->
                            <div class="form-group">
                                <label for="kategori">Kategori</label>
                                <select class="form-control" id="kategori" name="category">
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Banyak -->
                            <div class="form-group">
                                <label for="banyak">Banyak</label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <button type="button" class="quantity-left-minus btn btn-danger btn-number" data-type="minus">
                                            <i class="fas fa-minus"></i>
                                        </button>
                                    </div>
                                    <input type="text" id="quantity" name="quantity" class="form-control text-center" value="1" min="1" max="100">
                                    <div class="input-group-append">
                                        <button type="button" class="quantity-right-plus btn btn-success btn-number" data-type="plus">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Opsi Penjemputan -->
                            <div class="form-group">
                                <label for="pickup_option">Opsi Penjemputan</label>
                                <select class="form-control" id="pickup_option" name="pickup_option" required>
                                    <option value="">-- Pilih Opsi --</option>
                                    <option value="none">Tidak Perlu Penjemputan</option>
                                    <option value="wa">Penjemputan via WhatsApp</option>
                                    <option value="app">Penjemputan via Website</option>
                                </select>
                            </div>

                            <!-- Input Lokasi Sharelok -->
                            <div class="form-group d-none" id="pickup_location_wrapper">
                                <label for="pickup_location">Lokasi Sharelok</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="pickup_location" name="pickup_location" placeholder="Masukkan titik lokasi / sharelok">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-primary" data-toggle="modal" data-target="#mapModal">
                                            Pilih di Peta
                                        </button>
                                    </div>
                                </div>
                                <small class="text-muted">Masukkan alamat lengkap atau pilih lokasi di peta.</small>
                            </div>

                            <!-- Link WA Manual -->
                            <div class="form-group d-none" id="pickup_wa_wrapper">
                                <a href="https://wa.me/6285283305179?text=Halo%20Laundry,%20mohon%20jemput%20laundry%20saya"
                                   target="_blank" id="pickup_wa_link" class="btn btn-success btn-block">
                                    Chat Admin via WhatsApp
                                </a>
                            </div>

                            <div class="text-right">
                                <button type="submit" class="btn btn-primary">Tambah Pesanan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- KANAN: TABEL PESANAN -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">Daftar Pesanan</h5>
                    </div>
                    <div class="card-body">
                        <table id="tbl-input-transaksi" class="table table-striped table-bordered dt-responsive nowrap">
                            <thead class="thead-light">
                                <tr>
                                    <th>No</th>
                                    <th>Barang</th>
                                    <th>Servis</th>
                                    <th>Kategori</th>
                                    <th>Banyak</th>
                                    <th>Harga</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if (isset($sessionTransaction) && count($sessionTransaction) > 0)
                                    @foreach ($sessionTransaction as $index => $trx)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>{{ $trx['itemName'] }}</td>
                                            <td>{{ $trx['serviceName'] }}</td>
                                            <td>{{ $trx['categoryName'] }}</td>
                                            <td>{{ $trx['quantity'] }}</td>
                                            <td>Rp{{ number_format($trx['subTotal'], 0, ',', '.') }}</td>
                                            <td>
                                                <form action="{{ url('member/transactions-hapus-session/' . $index) }}" method="POST"
                                                      onsubmit="return confirm('Yakin ingin menghapus item ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger btn-sm">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                @endif
                            </tbody>
                        </table>

                        @if (isset($sessionTransaction) && count($sessionTransaction) > 0)
                            <button id="btn-bayar" class="btn btn-success btn-block mt-3" data-toggle="modal" data-target="#paymentsModal">
                                Bayar
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Map Modal -->
<div class="modal fade" id="mapModal" tabindex="-1" role="dialog" aria-labelledby="mapModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Pilih Lokasi Penjemputan</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="map"></div>
            </div>
        </div>
    </div>
</div>

<!-- Payment Modal -->
<div class="modal fade" id="paymentsModal" tabindex="-1" role="dialog" aria-labelledby="paymentsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-md" role="document">
        <form action="{{ url('member/transactions-store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="paymentsModalLabel">Pembayaran</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body">
                    <div class="alert alert-info">
                        <strong>Rekening Tujuan:</strong><br>
                        BUMDes MAKMUR SEJAHTERA<br>
                        Bank BRI: 1234-5678-9012-3456<br>
                        (Konfirmasi setelah transfer dengan mengunggah bukti pembayaran)
                    </div>

                    @if (isset($sessionTransaction) && count($sessionTransaction) > 0)
                        <div class="form-group">
                            <label for="metode_pembayaran">Tipe Service</label>
                            <select class="form-control" name="service_type_id" id="metode_pembayaran" required>
                                <option value="">-- Pilih Tipe Service --</option>
                                @foreach ($serviceTypes as $type)
                                    <option value="{{ $type->id }}" data-cost="{{ $type->cost }}">
                                        {{ $type->name }} - Rp{{ number_format($type->cost, 0, ',', '.') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    @if (!empty($vouchers) && count($vouchers) > 0)
                        <div class="form-group">
                            <label for="voucher">Pilih Voucher</label>
                            <select class="form-control" name="voucher_id" id="voucher">
                                <option value="">-- Tidak Menggunakan Voucher --</option>
                                @foreach ($vouchers as $voucher)
                                    <option value="{{ $voucher->id }}">
                                        {{ $voucher->code }} - {{ $voucher->discount_percentage }}% (Maks: Rp{{ number_format($voucher->max_discount, 0, ',', '.') }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="form-group">
                        <label for="upload_bukti">Upload Bukti Pembayaran</label>
                        <input type="file" class="form-control-file" id="upload_bukti" name="upload_bukti"
                               accept="image/*,application/pdf" required>
                        <small class="form-text text-muted">Unggah bukti transfer berupa gambar atau PDF (maks 2MB).</small>
                    </div>

                    <div class="form-group">
                        <label for="total">Total Bayar</label>
                        <input type="text" class="form-control" id="total" name="total"
                               value="Rp{{ number_format($totalPrice ?? 0, 0, ',', '.') }}" readonly>
                        <input type="hidden" name="payment-amount" id="payment_amount">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="submit" class="btn btn-success">Bayar Sekarang</button>
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('vendor/datatables/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('vendor/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
<script src="{{ asset('vendor/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
<script src="{{ asset('vendor/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>

<script async defer src="https://maps.googleapis.com/maps/api/js?key=AIzaSyACxGvbJboRS4fwCiOoNVhn0wkZ01V59Ss&callback=initMap"></script>

<script>
let map, marker, geocoder;

function initMap() {
    const initialPos = { lat: -8.2192, lng: 114.3696 }; // Banyuwangi
    geocoder = new google.maps.Geocoder();

    map = new google.maps.Map(document.getElementById("map"), {
        center: initialPos,
        zoom: 13
    });

    marker = new google.maps.Marker({
        position: initialPos,
        map: map,
        draggable: true
    });

    google.maps.event.addListener(marker, 'dragend', function () {
        geocodePosition(marker.getPosition());
    });

    map.addListener('click', function (event) {
        marker.setPosition(event.latLng);
        geocodePosition(event.latLng);
    });

    geocodePosition(initialPos);
}

function geocodePosition(pos) {
    geocoder.geocode({ location: pos }, function (results, status) {
        if (status === google.maps.GeocoderStatus.OK && results[0]) {
            document.getElementById('pickup_location').value = results[0].formatted_address;
        } else {
            document.getElementById('pickup_location').value = pos.lat() + ", " + pos.lng();
        }
    });
}

$(document).ready(function() {
    $('#tbl-input-transaksi').DataTable({
        searching: false,
        bPaginate: false,
        bLengthChange: false,
        bFilter: false,
        bInfo: false
    });

    // Quantity buttons
    $('.quantity-right-plus').click(function(e){
        e.preventDefault();
        let input = $('#quantity');
        input.val(parseInt(input.val()) + 1);
    });
    $('.quantity-left-minus').click(function(e){
        e.preventDefault();
        let input = $('#quantity');
        if(parseInt(input.val()) > 1) input.val(parseInt(input.val()) - 1);
    });

    // Update total bayar
    const metodeSelect = document.getElementById("metode_pembayaran");
    const totalInput = document.getElementById("total");
    const paymentAmount = document.getElementById("payment_amount");
    const baseTotal = {{ $totalPrice ?? 0 }};
    metodeSelect?.addEventListener("change", function() {
        const cost = parseInt(this.options[this.selectedIndex].getAttribute("data-cost")) || 0;
        const finalTotal = baseTotal + cost;
        totalInput.value = new Intl.NumberFormat("id-ID", { style: "currency", currency: "IDR", minimumFractionDigits: 0 }).format(finalTotal);
        paymentAmount.value = finalTotal;
    });

    // Pickup option logic
    $('#pickup_option').on('change', function () {
        $('#pickup_location_wrapper').addClass('d-none');
        $('#pickup_wa_wrapper').addClass('d-none');
        if (this.value === "app") $('#pickup_location_wrapper').removeClass('d-none');
        if (this.value === "wa") $('#pickup_wa_wrapper').removeClass('d-none');
    });
});
</script>
@endsection
