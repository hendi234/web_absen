<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
@vite('resources/css/app.css')
<link rel="icon" href="{{ asset('images/artur.png') }}" type="image/png" />
<title>Absen Masuk</title>

<!-- Face API -->
<script defer src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api/dist/face-api.min.js"></script>

<style>
.spinner {
    border: 3px solid #f3f3f3;
    border-top: 3px solid #065f46;
    border-radius: 50%;
    width: 16px;
    height: 16px;
    animation: spin 1s linear infinite;
    display: inline-block;
    margin-right: 5px;
    vertical-align: middle;
}
@keyframes spin { 
    0% { transform: rotate(0deg); } 
    100% { transform: rotate(360deg); } 
}
button:disabled {
    cursor: not-allowed;
    background-color: #9ca3af;
}
</style>
</head>
<body class="bg-gray-200">

@php
use Filament\Facades\Filament;
$user = Filament::auth()->user();
@endphp

<div class="max-w-[420px] mx-auto bg-white border-2 border-gray-200 rounded-md shadow-lg">

<!-- Header -->
<div class="px-6 h-[220px] bg-gradient-to-r from-emerald-900 to-emerald-700 text-white rounded-b-3xl flex items-center justify-between border-b-8 border-amber-500">
    <div>
        <h2 class="py-1 font-bold text-lg">{{ $user->name }}</h2>
        <h2 class="text-[16px]">{{ $user->employe->position }}</h2>
    </div>
    <img src="{{ $user->avatar_url 
        ? Storage::disk('karyawan')->url($user->avatar_url) 
        : 'https://ui-avatars.com/api/?name=' . urlencode($user->name) . '&background=random' }}" 
        class="w-16 h-16 rounded-full object-cover border border-gray-100" 
        alt="{{ $user->name }}" />
</div>

<!-- Judul -->
<div class="relative -mt-7 max-w-[380px] mx-auto p-4 bg-gradient-to-br from-white to-gray-100 rounded-2xl shadow-lg border border-gray-200 text-center">
    <img src="{{ asset('images/iconabsen.png') }}" alt="Icon Absen" class="w-10 h-10 mx-auto" />
    <h1 class="text-xl font-semibold">Absen Masuk</h1>
    <h2 class="text-lg">{{ \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d F Y') }}</h2>
</div>

<!-- Alert -->
@if (session('success'))
<div class="bg-green-100 text-green-800 p-4 rounded-md max-w-[380px] mx-auto mt-4 text-center border border-green-300">
    {{ session('success') }}
</div>
@endif

@if (session('error'))
<div class="bg-red-100 text-red-800 p-4 rounded-md max-w-[380px] mx-auto mt-4 text-center border border-red-300">
    {{ session('error') }}
</div>
@endif

@if ($errors->any())
<div class="bg-red-100 text-red-700 p-4 rounded-md m-4">
    <strong>Ada kesalahan:</strong>
    <ul class="list-disc list-inside">
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<!-- Form -->
<form id="absenForm" action="{{ route('absenmasuk.absenMasuk') }}" method="POST" enctype="multipart/form-data">
@csrf

<!-- Lokasi -->
<div class="max-w-[380px] mx-auto my-6 p-4 bg-gradient-to-br from-white to-gray-100 rounded-2xl shadow border border-gray-200 text-center">
    <img src="{{ asset('images/iconloc.png') }}" alt="Icon Lokasi" class="w-12 h-12 mx-auto mt-2" />
    <h1 class="text-xl font-semibold py-2">Ambil Lokasi Anda</h1>
    <button type="button" id="getLocation" class="mt-2 bg-emerald-800 text-white py-2 px-4 rounded-lg hover:bg-emerald-700 transition">
        Dapatkan Lokasi
    </button>
    <div id="notification" class="hidden mt-2 p-2 rounded text-white text-sm"></div>
</div>

<input type="hidden" name="user_id" value="{{ auth()->user()->id }}">
<input type="hidden" name="latitude" id="latitude" value="">
<input type="hidden" name="longitude" id="longitude" value="">
<input type="hidden" name="foto" id="fotoInput" value="">
<input type="hidden" name="time_attendance" id="time_attendance" value="{{ \Carbon\Carbon::now()->locale('id') }}">

<!-- Foto -->
<div class="max-w-[380px] mx-auto my-6 p-4 bg-gradient-to-br from-white to-gray-100 rounded-2xl shadow border border-gray-200 text-center">
    <label class="block mb-2 text-xl font-semibold text-gray-900">Ambil Foto</label>
    <video id="video" class="w-full border border-gray-300 rounded-lg" autoplay playsinline></video>
    <div class="flex justify-center mt-4">
        <button type="button" id="capture" class="bg-emerald-800 text-white py-2 px-4 rounded-lg hover:bg-emerald-700 transition" disabled>
            Ambil Foto
        </button>
    </div>
    <canvas id="canvas" class="hidden"></canvas>
    <img id="photo" class="hidden mt-4 w-full border border-gray-300 rounded-lg" alt="Captured Image">
    <div id="photoWarning" class="hidden mt-2 text-red-600 text-sm text-center"></div>
</div>

<!-- Keterangan -->
<div class="p-4">
    <label for="desc" class="block text-xl font-semibold text-center mb-2">
        Keterangan
    </label>
    <textarea
        name="desc"
        id="desc"
        rows="4"
        class="w-full p-2.5 text-sm bg-gray-50 rounded-lg border border-gray-300 focus:ring-blue-500 focus:border-blue-500"
        placeholder="Lokasi Event (ICE BSD, RCPP, KOKAS....)">
    </textarea>
</div>

<!-- Submit -->
<div class="flex justify-center items-center py-4">
    <button type="submit" id="submitBtn" class="bg-gray-400 text-white py-2 px-4 rounded-lg cursor-not-allowed transition duration-200 text-[14px]" disabled>
        Absen Masuk
    </button>
</div>
</form>
</div>

<script>
const notif = document.getElementById('notification');
const latitude = document.getElementById('latitude');
const longitude = document.getElementById('longitude');
const fotoInput = document.getElementById('fotoInput');
const photoWarning = document.getElementById('photoWarning');
const submitBtn = document.getElementById('submitBtn');
const descInput = document.getElementById('desc');
const captureButton = document.getElementById('capture');
const video = document.getElementById('video');
const canvas = document.getElementById('canvas');
const photo = document.getElementById('photo');

let faceDetected = false;

// Ambil lokasi
document.getElementById('getLocation').addEventListener('click', function () {
    notif.innerHTML = '<span class="spinner"></span> Mencari lokasi...';
    notif.classList.remove('hidden', 'bg-red-500', 'bg-green-500');
    notif.classList.add('bg-amber-500');

    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            pos => {
                latitude.value = pos.coords.latitude;
                longitude.value = pos.coords.longitude;
                notif.innerText = '✅ Lokasi berhasil diambil';
                enableSubmitCheck(); // <--- pastikan tombol diperiksa setelah lokasi valid
            },
            err => {
                let msg = '';
                switch(err.code){
                    case err.PERMISSION_DENIED: msg = '❌ Akses lokasi ditolak.'; break;
                    case err.POSITION_UNAVAILABLE: msg = '❌ Lokasi tidak tersedia.'; break;
                    case err.TIMEOUT: msg = '⏰ Lokasi tidak ditemukan. Hidupkan lokasi'; break;
                    default: msg = '⚠️ Gagal mengambil lokasi.'; 
                }
                notif.innerText = msg;
                notif.classList.remove('bg-amber-500');
                notif.classList.add('bg-red-500');
            },
            { enableHighAccuracy: true, timeout: 8000, maximumAge: 0 }
        );
    } else {
        notif.innerText = '❌ Browser tidak mendukung geolokasi.';
        notif.classList.remove('bg-amber-500');
        notif.classList.add('bg-red-500');
    }
});

// Kamera HD + Foto + Brightness otomatis
captureButton.disabled = true;
navigator.mediaDevices.getUserMedia({ 
    video: { 
        facingMode: "user", 
        width: { ideal: 1280 }, 
        height: { ideal: 1280 } 
    } 
})
.then(stream => {
    video.srcObject = stream;
    video.addEventListener('loadedmetadata', () => captureButton.disabled=false);
})
.catch(() => {
    video.classList.add('hidden');
    photoWarning.innerText="⚠️ Kamera perlu diizinkan.";
    photoWarning.classList.remove('hidden');
    captureButton.style.display='none';
});

// Load face-api
async function loadModels(){ 
    await faceapi.nets.tinyFaceDetector.loadFromUri('https://cdn.jsdelivr.net/npm/@vladmandic/face-api/model/'); 
}

// Brightness
function enhanceBrightness(ctx,width,height,factor=1.5){
    const imageData=ctx.getImageData(0,0,width,height);
    const data=imageData.data;
    for(let i=0;i<data.length;i+=4){
        data[i]=Math.min(data[i]*factor,255);
        data[i+1]=Math.min(data[i+1]*factor,255);
        data[i+2]=Math.min(data[i+2]*factor,255);
    }
    ctx.putImageData(imageData,0,0);
}

function getAverageBrightness(ctx,width,height){
    const data=ctx.getImageData(0,0,width,height).data;
    let sum=0;
    for(let i=0;i<data.length;i+=4){ 
        sum += 0.299*data[i]+0.587*data[i+1]+0.114*data[i+2]; 
    }
    return sum/(data.length/4);
}

function enhanceBrightnessIfNeeded(ctx,width,height){ 
    if(getAverageBrightness(ctx,width,height)<80) enhanceBrightness(ctx,width,height,1.5); 
}

// Capture foto HD
captureButton.addEventListener('click', async()=>{
    if(!video.srcObject || video.videoWidth===0 || video.videoHeight===0){
        photoWarning.innerText="⚠️ Kamera belum siap.";
        photoWarning.classList.remove('hidden');
        return;
    }

    canvas.width=video.videoWidth;
    canvas.height=video.videoHeight;
    const ctx=canvas.getContext('2d');
    ctx.drawImage(video,0,0,canvas.width,canvas.height);
    enhanceBrightnessIfNeeded(ctx,canvas.width,canvas.height);

    // Ambil foto HD (jpeg 95%)
    const dataURL=canvas.toDataURL('image/jpeg',0.95);
    photo.src=dataURL;
    photo.classList.remove('hidden');
    fotoInput.value=dataURL;

    photoWarning.innerText="🔍 Mendeteksi wajah...";
    photoWarning.classList.remove('hidden');
    await loadModels();
    const detections=await faceapi.detectAllFaces(canvas,new faceapi.TinyFaceDetectorOptions());
    if(detections.length>0){
        faceDetected=true;
        photoWarning.innerText=`✅ Wajah terdeteksi`;
    } else{
        faceDetected=false;
        photoWarning.innerText="❌ Tidak ada wajah terdeteksi, pastikan cahaya cukup.";
    }
    enableSubmitCheck();
});

// Enable tombol submit
function enableSubmitCheck(){
    if (
        latitude.value &&
        longitude.value &&
        fotoInput.value &&
        faceDetected &&
        descInput.value.trim() !== ''
    ){
        submitBtn.disabled = false;
        submitBtn.classList.remove('bg-gray-400','cursor-not-allowed');
        submitBtn.classList.add('bg-emerald-800','hover:bg-emerald-700');
    } else {
        submitBtn.disabled = true;
        submitBtn.classList.add('bg-gray-400','cursor-not-allowed');
        submitBtn.classList.remove('bg-emerald-800','hover:bg-emerald-700');
    }
}

descInput.addEventListener('input', enableSubmitCheck);

// Validasi sebelum submit
document.getElementById('absenForm').addEventListener('submit',e=>{
    if(!latitude.value || !longitude.value){
        e.preventDefault();
        notif.innerText="⚠️ Lokasi wajib diambil sebelum submit.";
        notif.classList.remove('hidden','bg-green-500');
        notif.classList.add('bg-red-500');
    } else if(!fotoInput.value){
        e.preventDefault();
        photoWarning.innerText="⚠️ Harap ambil foto terlebih dahulu.";
        photoWarning.classList.remove('hidden');
    } else if(!faceDetected){
        e.preventDefault();
        photoWarning.innerText="❌ Wajah belum terdeteksi atau cahaya kurang.";
        photoWarning.classList.remove('hidden');
    }
});
</script>
</body>
</html>
