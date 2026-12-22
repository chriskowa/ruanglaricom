<!-- Pickup Modal -->
<div id="pickupModal" class="fixed inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm transition-opacity"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-2xl bg-slate-800 border border-slate-700 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg">
                <form id="pickupForm" method="POST">
                    @csrf
                    <div class="p-6">
                        <h3 class="text-lg font-bold text-white mb-4">Race Pack Pickup</h3>
                        <input type="hidden" name="participant_id" id="participant_id">
                        
                        <div class="mb-4">
                            <label class="block text-xs font-medium text-slate-400 mb-1">Participant Name</label>
                            <input type="text" id="participant_name_display" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm" readonly>
                        </div>

                        <div class="mb-4">
                            <label class="block text-xs font-medium text-slate-400 mb-1">Status</label>
                            <select name="is_picked_up" id="pickup_status" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none">
                                <option value="0">Not Picked Up</option>
                                <option value="1">Picked Up</option>
                            </select>
                        </div>

                        <div id="picked_by_container" class="mb-4 hidden">
                            <label class="block text-xs font-medium text-slate-400 mb-1">Picked Up By (Name)</label>
                            <input type="text" name="picked_up_by" id="picked_up_by" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none" placeholder="e.g. Self or Delegate Name">
                        </div>
                    </div>
                    <div class="bg-slate-900/50 px-6 py-4 flex justify-end gap-3">
                        <button type="button" onclick="closePickupModal()" class="px-4 py-2 rounded-lg border border-slate-600 text-slate-300 hover:bg-slate-700 text-sm font-bold">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-yellow-500 hover:bg-yellow-400 text-black text-sm font-bold">Save Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>


<!-- Detail Modal -->
<div id="detailModal" class="fixed inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm transition-opacity"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-center justify-center p-4 text-center">
            <div class="relative transform overflow-hidden rounded-2xl bg-slate-800 border border-slate-700 text-left shadow-xl transition-all w-full max-w-2xl">
                <!-- Header -->
                <div class="bg-slate-900/50 px-6 py-4 border-b border-slate-700 flex justify-between items-center">
                    <div>
                        <h3 class="text-lg font-bold text-white">Participant Details</h3>
                        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-400 mt-1">
                            <span class="flex items-center gap-1.5">
                                <span>No. Registrasi:</span>
                                <span id="dm_public_ref" class="font-mono font-bold text-yellow-400 select-all cursor-pointer hover:underline" onclick="copyPublicRef()" title="Klik untuk salin No. Registrasi">-</span>
                            </span>
                            <span class="text-slate-600">•</span>
                            <span class="flex items-center gap-1">
                                <span>ID:</span>
                                <span id="dm_participant_id" class="font-mono text-slate-300">-</span>
                            </span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="openEticketModalFromDetail()" class="px-2.5 py-1 rounded-md bg-yellow-500/10 hover:bg-yellow-500/20 text-yellow-400 border border-yellow-500/30 text-xs font-semibold flex items-center gap-1.5 transition-colors" title="Lihat dan Cetak E-Ticket Peserta">
                            <svg class="w-3.5 h-3.5 text-yellow-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" /></svg>
                            E-Ticket
                        </button>
                        <button type="button" id="btn_edit_participant" onclick="toggleEditMode(true)" class="text-blue-400 hover:text-blue-300 text-sm font-medium transition-colors flex items-center">
                            <svg class="w-4 h-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                            Edit
                        </button>
                        <button type="button" onclick="closeDetailModal()" class="text-slate-400 hover:text-white ml-2">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                </div>
                
                <!-- Notification Area -->
                <div id="edit_notification" class="hidden px-6 pt-4"></div>

                <div class="p-6">
                    <form id="editParticipantForm">
                        <input type="hidden" id="edit_id" name="id">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Personal Info -->
                            <div>
                                <h4 class="text-sm font-bold text-yellow-500 uppercase tracking-wider mb-3">Personal Info</h4>
                                
                                <!-- Photo Verification Box (COD / Biometrics) -->
                                <div id="dm_photo_container" class="mb-4 p-3.5 rounded-xl bg-slate-900/70 border border-slate-700/80">
                                    <div class="flex items-center justify-between gap-2 mb-2.5">
                                        <span class="text-xs font-bold text-slate-300 uppercase tracking-wider flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5 text-yellow-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                            Foto Wajah / Identitas (COD)
                                        </span>
                                        <span id="dm_photo_badge" class="text-[10px] font-bold px-2 py-0.5 rounded bg-slate-800 text-slate-400 border border-slate-700">Tidak Ada Foto</span>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-lg bg-slate-800 border border-slate-700 overflow-hidden flex items-center justify-center shrink-0">
                                            <img id="dm_photo_img" src="" alt="Foto Peserta" class="w-full h-full object-cover hidden cursor-pointer hover:opacity-90 transition" onclick="openPhotoViewer(this.src)" title="Klik untuk perbesar foto">
                                            <div id="dm_photo_empty" class="flex flex-col items-center justify-center text-slate-500 p-2 text-center">
                                                <svg class="w-6 h-6 text-slate-600 mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                                                <span class="text-[10px] leading-tight">Tidak Ada Foto</span>
                                            </div>
                                        </div>
                                        <div class="flex-1 min-w-0 space-y-1.5">
                                            <p class="text-xs text-slate-400 leading-relaxed" id="dm_photo_help">
                                                Foto verifikasi peserta saat registrasi (kamera/upload).
                                            </p>
                                            <div class="flex items-center gap-2">
                                                <button type="button" id="dm_photo_view_btn" onclick="openPhotoViewer(document.getElementById('dm_photo_img').src)" class="hidden px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 text-xs font-bold transition flex items-center gap-1">
                                                    <svg class="w-3 h-3 text-yellow-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                                    Perbesar Foto
                                                </button>
                                                <a id="dm_photo_link" href="#" target="_blank" rel="noopener noreferrer" class="hidden text-xs text-yellow-400 hover:text-yellow-300 underline font-medium">
                                                    Unduh
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="space-y-3">
                                    <!-- Name -->
                                    <div>
                                        <div class="text-xs text-slate-500">Full Name</div>
                                        <div class="view-mode text-white font-medium" id="dm_name"></div>
                                        <input type="text" name="name" id="edit_name" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500">
                                    </div>
                                    
                                    <!-- ID Card -->
                                     <div>
                                         <div class="text-xs text-slate-500">ID Card</div>
                                         <div class="view-mode text-white" id="dm_id_card"></div>
                                         <input type="text" name="id_card" id="edit_id_card" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500">
                                     </div>

                                    <!-- Gender -->
                                    <div>
                                        <div class="text-xs text-slate-500">Gender</div>
                                        <div class="view-mode text-white capitalize" id="dm_gender"></div>
                                        <select name="gender" id="edit_gender" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none">
                                            <option value="male">Male</option>
                                            <option value="female">Female</option>
                                        </select>
                                    </div>
                                    
                                    <!-- DOB -->
                                    <div>
                                        <div class="text-xs text-slate-500">Date of Birth</div>
                                        <div class="view-mode text-white" id="dm_dob"></div>
                                        <input type="date" name="date_of_birth" id="edit_date_of_birth" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none">
                                    </div>

                                    <!-- Email -->
                                    <div>
                                        <div class="text-xs text-slate-500">Email</div>
                                        <div class="view-mode text-white" id="dm_email"></div>
                                        <input type="email" name="email" id="edit_email" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500">
                                    </div>

                                    <!-- Phone -->
                                     <div>
                                         <div class="text-xs text-slate-500">Phone</div>
                                         <div class="view-mode text-white" id="dm_phone"></div>
                                         <input type="text" name="phone" id="edit_phone" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500">
                                     </div>

                                     <!-- Emergency Contact Name -->
                                     <div>
                                         <div class="text-xs text-slate-500">Emergency Contact Name</div>
                                         <div class="view-mode text-white" id="dm_emergency_contact_name"></div>
                                         <input type="text" name="emergency_contact_name" id="edit_emergency_contact_name" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500">
                                     </div>

                                     <!-- Emergency Contact Number -->
                                     <div>
                                         <div class="text-xs text-slate-500">Emergency Contact Number (Call)</div>
                                         <div class="view-mode text-white" id="dm_emergency_contact_number"></div>
                                         <input type="text" name="emergency_contact_number" id="edit_emergency_contact_number" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500">
                                     </div>

                                     <!-- Emergency Contact Relation -->
                                     <div>
                                         <div class="text-xs text-slate-500">Hubungan Kontak Darurat</div>
                                         <div class="view-mode text-white" id="dm_emergency_contact_relation"></div>
                                         <input type="text" name="emergency_contact_relation" id="edit_emergency_contact_relation" maxlength="50" placeholder="Orang Tua / Pasangan / Saudara" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500">
                                     </div>

                                    <!-- Address Info -->
                                    <div class="pt-2 border-t border-slate-700/50 mt-2">
                                        <div class="text-xs text-slate-500 mb-1">Full Address</div>
                                        
                                        <!-- Address -->
                                        <div class="view-mode text-white text-sm mb-1" id="dm_address"></div>
                                        <textarea name="address" id="edit_address" rows="2" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none mb-2 placeholder-slate-500" placeholder="Address"></textarea>
                                        
                                        <!-- City & Province -->
                                        <div class="view-mode text-xs text-slate-400">
                                            <span id="dm_city"></span>, <span id="dm_province"></span> <span id="dm_postal_code"></span>
                                        </div>
                                        <div class="edit-mode hidden grid grid-cols-2 gap-2">
                                            <input type="text" name="city" id="edit_city" placeholder="City" class="w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500">
                                            <input type="text" name="province" id="edit_province" placeholder="Province" class="w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500">
                                            <input type="text" name="postal_code" id="edit_postal_code" placeholder="Postal Code" class="w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none col-span-2 placeholder-slate-500">
                                        </div>
                                    </div>
                                    
                                    <!-- Attendance Status -->
                                    <div class="pt-2 border-t border-slate-700/50 mt-2">
                                        <div class="flex items-center justify-between mb-1">
                                            <div class="text-xs text-slate-500">Attendance (Race Pack)</div>
                                            <button type="button" id="dm_quick_pickup_toggle_btn" onclick="quickTogglePickupFromModal()" class="view-mode text-[11px] px-2 py-0.5 rounded bg-slate-700 hover:bg-slate-600 text-slate-200 border border-slate-600 transition flex items-center gap-1" title="Ubah status pengambilan race pack secara instan">
                                                <span>Ubah Status</span>
                                            </button>
                                        </div>
                                        <div class="view-mode">
                                            <div id="dm_attendance_badge"></div>
                                            <div id="dm_picked_up_by_text" class="text-xs text-slate-400 mt-1"></div>
                                        </div>
                                        <div class="edit-mode hidden space-y-2">
                                            <select name="is_picked_up" id="edit_is_picked_up" class="w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none" onchange="toggleEditPickedUpByField()">
                                                <option value="0">Not Picked Up</option>
                                                <option value="1">Picked Up</option>
                                            </select>
                                            <div id="edit_picked_up_by_wrapper">
                                                <div class="text-xs text-slate-400 mb-0.5">Diambil Oleh:</div>
                                                <input type="text" name="picked_up_by" id="edit_picked_up_by" placeholder="Nama pengambil race pack" class="w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Keterangan -->
                                    <div class="pt-2 border-t border-slate-700/50 mt-2">
                                        <div class="text-xs text-slate-500">Keterangan</div>
                                        <div class="view-mode text-white text-sm" id="dm_notes" style="white-space: pre-wrap;">-</div>
                                        <textarea name="notes" id="edit_notes" rows="2" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500" placeholder="Keterangan / Catatan"></textarea>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Race Info (Read Only) -->
                            <div>
                                <h4 class="text-sm font-bold text-neon-cyan uppercase tracking-wider mb-3">Race Info</h4>
                                <div class="space-y-3">
                                    <!-- Category -->
                                    <div>
                                        <div class="text-xs text-slate-500">Category</div>
                                        <div class="view-mode text-white font-bold" id="dm_category"></div>
                                        <select name="race_category_id" id="edit_race_category_id" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none">
                                            @foreach($event->categories as $cat)
                                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <!-- BIB -->
                                    <div>
                                        <div class="text-xs text-slate-500">BIB Number</div>
                                        <div class="view-mode text-white font-mono text-lg text-yellow-400" id="dm_bib"></div>
                                        <input type="text" name="bib_number" id="edit_bib_number" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none font-mono">
                                    </div>
                                    <!-- Nama di BIB -->
                                    <div>
                                        <div class="text-xs text-slate-500">Nama di BIB</div>
                                        <div class="view-mode text-white font-semibold" id="dm_bib_name"></div>
                                        <input type="text" name="bib_name" id="edit_bib_name" maxlength="30" placeholder="Maks. 30 karakter" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none">
                                    </div>
                                    <!-- Jersey -->
                                    <div>
                                        <div class="text-xs text-slate-500">Jersey Size</div>
                                        <div class="view-mode text-white inline-flex items-center justify-center w-8 h-8 rounded bg-slate-700 border border-slate-600 font-bold" id="dm_jersey"></div>
                                        <input type="text" name="jersey_size" id="edit_jersey_size" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none">
                                    </div>
                                    <!-- Blood Type -->
                                    <div>
                                        <div class="text-xs text-slate-500">Golongan Darah</div>
                                        <div class="view-mode text-white inline-flex items-center justify-center w-8 h-8 rounded bg-slate-700 border border-slate-600 font-bold" id="dm_blood_type"></div>
                                        <select name="blood_type" id="edit_blood_type" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none">
                                            <option value="">-</option>
                                            <option value="A">A</option>
                                            <option value="B">B</option>
                                            <option value="AB">AB</option>
                                            <option value="O">O</option>
                                        </select>
                                    </div>
                                    <!-- Riwayat Penyakit -->
                                    <div class="col-span-2">
                                        <div class="text-xs text-slate-500">Riwayat Penyakit / Alergi</div>
                                        <div class="view-mode text-white text-xs whitespace-pre-line" id="dm_medical_history"></div>
                                        <textarea name="medical_history" id="edit_medical_history" rows="2" maxlength="500" placeholder="Tidak ada / Asma / Alergi obat..." class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none"></textarea>
                                    </div>
                                    <!-- Age Group -->
                                    <div><div class="text-xs text-slate-500">Age Group</div><div class="text-white" id="dm_age_group"></div></div>
                                    <!-- Target Time -->
                                    <div>
                                        <div class="text-xs text-slate-500">Target Time</div>
                                        <div class="view-mode text-white font-mono" id="dm_target_time"></div>
                                        <input type="text" name="target_time" id="edit_target_time" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none font-mono" placeholder="HH:MM:SS">
                                    </div>
                                    <!-- Strava Link -->
                                    <div class="col-span-2">
                                        <div class="text-xs text-slate-500">Strava Activity / Link</div>
                                        <div class="view-mode text-white text-xs" id="dm_strava_url"></div>
                                        <input type="url" name="strava_url" id="edit_strava_url" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none" placeholder="https://www.strava.com/activities/...">
                                    </div>
                                </div>

                                <h4 class="text-sm font-bold text-blue-400 uppercase tracking-wider mb-3 mt-6">PIC Info</h4>
                                <div class="space-y-3">
                                    <div>
                                        <div class="text-xs text-slate-500">PIC Name</div>
                                        <div class="view-mode text-white" id="dm_pic_name"></div>
                                        <input type="text" name="pic_name" id="edit_pic_name" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500" placeholder="PIC Name">
                                    </div>
                                    <div>
                                        <div class="text-xs text-slate-500">PIC Phone</div>
                                        <div class="view-mode text-white" id="dm_pic_phone"></div>
                                        <input type="text" name="pic_phone" id="edit_pic_phone" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500" placeholder="PIC Phone">
                                    </div>
                                    <div>
                                        <div class="text-xs text-slate-500">PIC Email</div>
                                        <div class="view-mode text-white" id="dm_pic_email"></div>
                                        <input type="email" name="pic_email" id="edit_pic_email" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500" placeholder="PIC Email">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-6 pt-6 border-t border-slate-700">
                            <h4 class="text-sm font-bold text-slate-300 uppercase tracking-wider mb-3">Status & Transaksi</h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="space-y-3">
                                    <div>
                                        <div class="text-xs text-slate-500">No. Registrasi (Invoice)</div>
                                        <div class="view-mode flex items-center gap-2 mt-0.5">
                                            <span class="font-mono font-bold text-yellow-400 text-sm select-all" id="dm_public_ref_trx">-</span>
                                            <button type="button" onclick="copyPublicRef()" class="px-2 py-0.5 rounded bg-slate-700 hover:bg-slate-600 text-slate-300 text-[11px] font-medium transition" title="Salin No. Registrasi">Salin</button>
                                        </div>
                                    </div>
                                    <div><div class="text-xs text-slate-500">Transaction Date</div><div class="text-white" id="dm_trx_date"></div></div>
                                    <div>
                                        <div class="text-xs text-slate-500">Payment Method</div>
                                        <div class="view-mode flex flex-wrap items-center gap-2 mt-0.5">
                                            <span class="text-white uppercase font-semibold text-sm" id="dm_payment_method"></span>
                                            <span id="dm_midtrans_verify_badge" class="hidden"></span>
                                            <button type="button" id="dm_check_midtrans_btn" onclick="reverifyMidtransFromModal(this)" class="hidden px-2 py-0.5 rounded bg-slate-800 hover:bg-slate-700 border border-slate-600 text-lime-300 text-[11px] font-semibold transition cursor-pointer" title="Cek status terbaru transaksi ini langsung ke Midtrans API">
                                                Cek Midtrans
                                            </button>
                                        </div>
                                        <div class="edit-mode hidden mt-1">
                                            <select name="payment_gateway" id="edit_payment_gateway" class="w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none">
                                                <option value="midtrans">Midtrans</option>
                                                <option value="moota">Moota</option>
                                                <option value="manual_transfer">Transfer Bank Manual (Offline)</option>
                                                <option value="manual">Input Manual / Cash (EO/Admin)</option>
                                                <option value="manual_csv">Import CSV (Manual CSV)</option>
                                                <option value="cod">COD (Bayar di Tempat)</option>
                                                <option value="free">Gratis / Kupon 100%</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="text-xs text-slate-500">Nominal Pembayaran</div>
                                        <div class="view-mode font-mono font-semibold text-white text-sm tabular-nums mt-0.5" id="dm_payment_amount">-</div>
                                    </div>
                                    <div>
                                        <div class="text-xs text-slate-500">Coupon</div>
                                        <div class="view-mode text-white font-mono" id="dm_coupon"></div>
                                        <select name="coupon_id" id="edit_coupon_id" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none">
                                            <option value="">-- No Coupon --</option>
                                            @foreach($coupons as $coupon)
                                                <option value="{{ $coupon->id }}">
                                                    {{ $coupon->code }} ({{ $coupon->type == 'percent' ? (float)$coupon->value . '%' : 'Rp ' . number_format($coupon->value, 0, ',', '.') }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div id="dm_manual_transfer_info" class="hidden p-3 rounded-lg bg-amber-950/40 border border-amber-600/30 space-y-1.5 mt-2">
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="text-amber-300 font-semibold">Kode Unik Transfer</span>
                                            <span class="font-mono font-bold text-amber-200 text-sm px-2 py-0.5 rounded bg-amber-900/60 border border-amber-500/30" id="dm_unique_code">-</span>
                                        </div>
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="text-slate-400">Total Tagihan Transfer</span>
                                            <span class="font-mono font-bold text-white text-sm" id="dm_final_amount">-</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="space-y-3">
                                    <div>
                                        <div class="flex items-center justify-between mb-1">
                                            <div class="text-xs text-slate-500">Payment Status</div>
                                            <div class="view-mode relative inline-block" id="dm_payment_quick_wrapper">
                                                <button type="button" onclick="toggleModalPaymentQuickDropdown(event)" class="text-[11px] px-2 py-0.5 rounded bg-slate-700 hover:bg-slate-600 text-slate-200 border border-slate-600 transition flex items-center gap-1" title="Ubah status pembayaran langsung">
                                                    <span>Ubah Status</span>
                                                    <svg class="w-3 h-3 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                                                </button>
                                                <div id="dm_payment_dropdown" class="absolute right-0 mt-1 w-36 bg-slate-900 border border-slate-700 rounded-lg shadow-xl hidden z-30 py-1">
                                                    <button type="button" class="w-full text-left px-3 py-1.5 text-xs hover:bg-slate-800 text-yellow-400" onclick="quickChangePaymentFromModal('pending')">Pending</button>
                                                    <button type="button" class="w-full text-left px-3 py-1.5 text-xs hover:bg-slate-800 text-green-400" onclick="quickChangePaymentFromModal('paid')">Paid</button>
                                                    <button type="button" class="w-full text-left px-3 py-1.5 text-xs hover:bg-slate-800 text-rose-400" onclick="quickChangePaymentFromModal('failed')">Failed</button>
                                                    <button type="button" class="w-full text-left px-3 py-1.5 text-xs hover:bg-slate-800 text-slate-400" onclick="quickChangePaymentFromModal('expired')">Expired</button>
                                                    <button type="button" class="w-full text-left px-3 py-1.5 text-xs hover:bg-slate-800 text-blue-400" onclick="quickChangePaymentFromModal('cod')">COD</button>
                                                    <button type="button" class="w-full text-left px-3 py-1.5 text-xs hover:bg-slate-800 text-rose-300" onclick="quickChangePaymentFromModal('cancelled')">Cancelled</button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="view-mode" id="dm_payment_status"></div>
                                        <div class="edit-mode hidden">
                                            <select name="payment_status" id="edit_payment_status" class="w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none">
                                                <option value="pending">Pending</option>
                                                <option value="paid">Paid</option>
                                                <option value="failed">Failed</option>
                                                <option value="expired">Expired</option>
                                                <option value="cod">COD</option>
                                                <option value="cancelled">Cancelled</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div><div class="text-xs text-slate-500">Approval Status</div><div id="dm_approval_status"></div></div>
                                    <div>
                                        <div class="flex items-center justify-between mb-1">
                                            <div class="text-xs text-slate-500">Addons</div>
                                            <button type="button" id="toggleEditAddonsJsonBtn" onclick="toggleEditAddonsJson()" class="edit-mode hidden text-[11px] text-slate-400 hover:text-white underline">Mode JSON</button>
                                        </div>
                                        <div id="dm_addons" class="view-mode space-y-1"></div>
                                        @php $eoEventAddons = $event->addons_with_quota ?? []; @endphp
                                        <div id="edit_addons_checklist" class="edit-mode hidden space-y-1.5 mt-1">
                                            @forelse($eoEventAddons as $addon)
                                                @php
                                                    $addonName = $addon['name'] ?? '-';
                                                    $addonPrice = (int) ($addon['price'] ?? 0);
                                                    $hasQuota = isset($addon['quota']) && $addon['quota'] !== null;
                                                    $remaining = $addon['remaining'] ?? null;
                                                @endphp
                                                <label class="flex items-center justify-between gap-2 p-2 rounded bg-slate-800/80 border border-slate-700 hover:border-slate-500 cursor-pointer text-xs">
                                                    <span class="flex items-center gap-2 min-w-0">
                                                        <input type="checkbox"
                                                            class="edit-addon-checkbox w-4 h-4 rounded border-slate-600 bg-slate-900 text-blue-500 focus:ring-blue-500"
                                                            data-name="{{ $addonName }}"
                                                            data-price="{{ $addonPrice }}"
                                                            onchange="syncEditAddonsJsonFromCheckboxes()">
                                                        <span class="text-slate-200 font-medium truncate">{{ $addonName }}</span>
                                                    </span>
                                                    <span class="flex items-center gap-2 shrink-0">
                                                        @if($hasQuota)
                                                            <span class="text-[10px] {{ ($remaining !== null && $remaining <= 0) ? 'text-rose-400' : 'text-slate-400' }}">Sisa: {{ $remaining }}</span>
                                                        @endif
                                                        @if($addonPrice > 0)
                                                            <span class="text-[11px] font-mono text-green-400">+Rp {{ number_format($addonPrice, 0, ',', '.') }}</span>
                                                        @endif
                                                    </span>
                                                </label>
                                            @empty
                                                <div class="text-[11px] text-slate-500 italic">Event ini tidak memiliki daftar add-on.</div>
                                            @endforelse
                                        </div>
                                        <textarea name="addons" id="edit_addons_json" rows="4" class="hidden w-full mt-2 bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-xs focus:border-blue-500 focus:outline-none font-mono placeholder-slate-500" placeholder='[{"name":"Jersey Extra","price":0}]'></textarea>
                                    </div>
                                </div>
                            </div>

                            <!-- Bukti Transfer / Pembayaran Section -->
                            <div id="dm_proof_section" class="hidden mt-4 p-3.5 rounded-lg bg-slate-900/90 border border-slate-700">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-xs font-bold text-slate-300 uppercase tracking-wider">Bukti Transfer</span>
                                    <span id="dm_proof_uploaded_at" class="text-[11px] text-slate-400 font-mono"></span>
                                </div>
                                <div class="flex items-start gap-3">
                                    <img id="dm_proof_img" src="" alt="Bukti Transfer" class="w-20 h-20 rounded-md object-cover border border-slate-700 shrink-0 cursor-pointer hover:opacity-80 transition" onclick="openPhotoViewer(this.src)">
                                    <div class="min-w-0 flex-1 space-y-1.5">
                                        <p id="dm_proof_notes" class="text-xs text-slate-300 italic"></p>
                                        <button type="button" onclick="openPhotoViewer(document.getElementById('dm_proof_img').src)" class="text-xs text-green-400 hover:underline flex items-center gap-1 font-semibold">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            Lihat Bukti Resolusi Penuh
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- Footer -->
                <div class="bg-slate-900 px-6 py-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-800">
                    <div class="view-mode flex items-center gap-2">
                        <button type="button" id="btn_detail_approve" onclick="approveParticipant(currentParticipantData.id, currentParticipantData.name)" class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-green-400 hover:text-green-300 border border-slate-700 hover:border-green-700 text-xs font-semibold flex items-center gap-1.5 transition-colors" title="Setujui dan kirim e-tiket">
                            <svg class="w-3.5 h-3.5 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                            Approve
                        </button>
                        <button type="button" id="btn_detail_reject" onclick="rejectParticipant(currentParticipantData.id, currentParticipantData.name)" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-rose-400 hover:text-rose-300 border border-slate-700 hover:border-rose-700/50 text-xs font-semibold flex items-center gap-1.5 transition-colors" title="Tolak pendaftaran peserta">
                            <svg class="w-3.5 h-3.5 text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" /></svg>
                            Tolak
                        </button>
                    </div>
                    <div class="view-mode flex items-center gap-2">
                        <button type="button" id="btn_detail_eticket" onclick="openEticketModalFromDetail()" class="px-3 py-1.5 rounded-lg bg-yellow-500/10 hover:bg-yellow-500/20 text-yellow-400 border border-yellow-500/40 text-xs font-semibold flex items-center gap-1.5 transition-colors" title="Lihat dan Cetak E-Ticket Peserta">
                            <svg class="w-3.5 h-3.5 text-yellow-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" /></svg>
                            E-Ticket
                        </button>
                        <button type="button" id="btn_create_user" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-semibold flex items-center gap-1.5 transition-colors">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" /></svg>
                            Add as User
                        </button>
                        <button type="button" id="btn_resend_email" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-semibold flex items-center gap-1.5 transition-colors">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                            Resend Email
                        </button>
                        <button type="button" onclick="closeDetailModal()" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 text-xs font-semibold transition-colors">Tutup</button>
                    </div>
                    <div class="edit-mode hidden flex gap-2 w-full justify-end">
                        <button type="button" onclick="cancelEdit()" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 text-xs font-semibold transition-colors">Batal</button>
                        <button type="button" onclick="saveParticipant()" class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-green-950 text-green-400 border border-slate-700 hover:border-green-700 text-xs font-semibold transition-colors flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                            Simpan Perubahan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Photo Fullscreen Viewer Modal -->
<div id="photoViewerModal" class="fixed inset-0 z-[100] hidden flex items-center justify-center p-4 bg-black/90 backdrop-blur-sm" onclick="closePhotoViewer()">
    <div class="relative max-w-2xl max-h-[90vh] flex flex-col items-center" onclick="event.stopPropagation()">
        <div class="w-full flex justify-between items-center pb-2 text-white text-xs font-bold">
            <span class="flex items-center gap-1.5">
                <svg class="w-4 h-4 text-yellow-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" /></svg>
                Foto Wajah / Identitas Peserta
            </span>
            <button type="button" onclick="closePhotoViewer()" class="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold transition flex items-center gap-1">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                Tutup
            </button>
        </div>
        <div class="rounded-xl overflow-hidden border border-slate-700 shadow-2xl bg-slate-900 max-h-[80vh] flex items-center justify-center">
            <img id="fullPhotoImg" src="" alt="Foto Peserta" class="max-w-full max-h-[80vh] object-contain">
        </div>
        <div class="mt-3 flex items-center gap-3">
            <a id="fullPhotoDownloadLink" href="#" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-lg bg-yellow-500 hover:bg-yellow-400 text-black text-xs font-bold transition flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                Buka di Tab Baru / Download
            </a>
            <button type="button" onclick="closePhotoViewer()" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition">
                Tutup
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function openPickupModal(id, name, isPickedUp, pickedBy) {
        document.getElementById('pickupModal').classList.remove('hidden');
        document.getElementById('participant_id').value = id;
        document.getElementById('participant_name_display').value = name;
        document.getElementById('pickup_status').value = isPickedUp ? '1' : '0';
        document.getElementById('picked_up_by').value = pickedBy || '';
        
        const form = document.getElementById('pickupForm');
        form.action = `{{ url('/eo/events/' . $event->id . '/participants') }}/${id}/status`;
        
        togglePickedByField();
    }

    function closePickupModal() {
        document.getElementById('pickupModal').classList.add('hidden');
    }

    window.togglePickupQuick = function(id, checkbox, runnerName) {
        const isPickedUp = checkbox.checked ? 1 : 0;
        const url = `{{ url('/eo/events/' . $event->id . '/participants') }}/${id}/status`;
        const tokenMeta = document.querySelector('meta[name="csrf-token"]');
        const csrf = tokenMeta ? tokenMeta.getAttribute('content') : '';
        
        checkbox.disabled = true;
        
        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                is_picked_up: isPickedUp,
                picked_up_by: isPickedUp ? runnerName : ''
            })
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            checkbox.disabled = false;
            if (res && res.success) {
                if (typeof window.currentParticipantData !== 'undefined' && window.currentParticipantData && window.currentParticipantData.id == id) {
                    window.currentParticipantData.is_picked_up = isPickedUp;
                    if (isPickedUp) {
                        window.currentParticipantData.picked_up_by = runnerName;
                    }
                    if (typeof updateModalAttendanceBadge === 'function') {
                        updateModalAttendanceBadge(isPickedUp, isPickedUp ? runnerName : '');
                    }
                }
                var p = (typeof window.currentParticipantsPage !== 'undefined') ? window.currentParticipantsPage : 1;
                if (typeof window.fetchParticipants === 'function') {
                    window.fetchParticipants(p);
                }
            } else {
                checkbox.checked = !isPickedUp;
                alert((res && res.message) ? res.message : 'Gagal update status');
            }
        })
        .catch(function(err) {
            console.error('togglePickupQuick error:', err);
            checkbox.disabled = false;
            checkbox.checked = !isPickedUp;
            alert('Terjadi kesalahan network');
        });
    };

        function populateEditForm() {
            
        if (!currentParticipantData) return;
        
        var d = currentParticipantData;
        console.log('Populating edit form with:', d);
        
        setValue('edit_name', d.name);
        setValue('edit_email', d.email);
        setValue('edit_phone', d.phone);
        setValue('edit_id_card', d.id_card);
        setValue('edit_emergency_contact_name', d.emergency_contact_name);
        setValue('edit_emergency_contact_number', d.emergency_contact_number);
        setValue('edit_emergency_contact_relation', d.emergency_contact_relation);
        setValue('edit_gender', d.gender || 'male');
        setValue('edit_pic_name', d.pic_name);
        setValue('edit_pic_phone', d.pic_phone);
        setValue('edit_pic_email', d.pic_email);
        
        // Handle Date Format for Input (YYYY-MM-DD)
        var dob = d.date_of_birth;
        if (dob && dob.length > 10) dob = dob.substring(0, 10);
        setValue('edit_date_of_birth', dob);
        
        setValue('edit_address', d.address);
        setValue('edit_city', d.city);
        setValue('edit_province', d.province);
        setValue('edit_postal_code', d.postal_code);
        setValue('edit_is_picked_up', (d.is_picked_up == 1 || d.is_picked_up === true || d.is_picked_up === '1') ? '1' : '0');
        setValue('edit_picked_up_by', d.picked_up_by || '');
        setValue('edit_payment_status', d.payment_status || 'pending');
        setValue('edit_payment_gateway', d.payment_gateway || d.payment_method || 'manual');
        
        // Explicitly set race category and log it
        var catId = d.race_category_id;
        
        console.log('Setting race category to:', catId);
        setValue('edit_race_category_id', catId);
        
        setValue('edit_bib_number', d.bib_number);
        setValue('edit_bib_name', d.bib_name);
        setValue('edit_jersey_size', d.jersey_size);
        setValue('edit_blood_type', d.blood_type);
        setValue('edit_medical_history', d.medical_history);
        setValue('edit_strava_url', d.strava_url);
        setValue('edit_target_time', d.target_time);

        setValue('edit_coupon_id', d.coupon_id);
        setValue('edit_notes', d.notes);
        var addons = Array.isArray(d.addons) ? d.addons : [];
        populateEditAddonsUI(addons);
        
        toggleEditPickedUpByField();
        togglePickedByField();
    }

    window.toggleEditPickedUpByField = function() {
        var select = document.getElementById('edit_is_picked_up');
        var wrapper = document.getElementById('edit_picked_up_by_wrapper');
        if (select && wrapper) {
            if (select.value === '1') {
                wrapper.classList.remove('hidden');
            } else {
                wrapper.classList.add('hidden');
            }
        }
    };

    window.populateEditAddonsUI = function(addons) {
        var list = Array.isArray(addons) ? addons : [];
        var selectedMap = {};
        list.forEach(function(item) {
            if (item && item.name) {
                selectedMap[String(item.name).trim()] = item;
            }
        });

        var checkboxes = document.querySelectorAll('#edit_addons_checklist .edit-addon-checkbox');
        var matchedNames = {};
        checkboxes.forEach(function(cb) {
            var name = String(cb.getAttribute('data-name') || '').trim();
            if (Object.prototype.hasOwnProperty.call(selectedMap, name)) {
                cb.checked = true;
                matchedNames[name] = true;
            } else {
                cb.checked = false;
            }
        });

        var jsonEl = document.getElementById('edit_addons_json');
        if (jsonEl) {
            jsonEl.value = JSON.stringify(list, null, 2);
            jsonEl.classList.add('hidden');
        }
    };

    window.syncEditAddonsJsonFromCheckboxes = function() {
        var jsonEl = document.getElementById('edit_addons_json');
        var checkboxes = document.querySelectorAll('#edit_addons_checklist .edit-addon-checkbox');
        var knownNames = {};
        var result = [];

        checkboxes.forEach(function(cb) {
            var name = String(cb.getAttribute('data-name') || '').trim();
            var price = parseInt(cb.getAttribute('data-price') || '0', 10) || 0;
            knownNames[name] = true;
            if (cb.checked) {
                result.push({ name: name, price: price });
            }
        });

        if (jsonEl && jsonEl.value.trim()) {
            try {
                var existing = JSON.parse(jsonEl.value.trim());
                if (Array.isArray(existing)) {
                    existing.forEach(function(item) {
                        var itemName = item && item.name ? String(item.name).trim() : '';
                        if (itemName && !knownNames[itemName]) {
                            result.push(item);
                        }
                    });
                }
            } catch (e) {}
        }

        if (jsonEl) {
            jsonEl.value = JSON.stringify(result, null, 2);
        }
    };

    window.toggleEditAddonsJson = function() {
        var jsonEl = document.getElementById('edit_addons_json');
        if (!jsonEl) return;
        jsonEl.classList.toggle('hidden');
    };

    window.collectEditAddonsPayload = function() {
        var jsonEl = document.getElementById('edit_addons_json');
        var isJsonVisible = jsonEl && !jsonEl.classList.contains('hidden');
        if (isJsonVisible) {
            var raw = jsonEl.value.trim();
            if (!raw) return [];
            try {
                return JSON.parse(raw);
            } catch (e) {
                return null;
            }
        }
        window.syncEditAddonsJsonFromCheckboxes();
        var syncedRaw = jsonEl ? jsonEl.value.trim() : '[]';
        try {
            return syncedRaw ? JSON.parse(syncedRaw) : [];
        } catch (e) {
            return null;
        }
    };

    window.updateModalPaymentBadge = function(status) {
        status = String(status || 'pending').toLowerCase();
        var badge = document.getElementById('dm_payment_status');
        if (!badge) return;
        badge.className = 'inline-flex items-center px-2.5 py-1 rounded text-xs font-bold border uppercase';
        if (status === 'paid') {
            badge.className += ' bg-green-950 text-green-300 border-green-800';
        } else if (status === 'pending') {
            badge.className += ' bg-amber-950 text-amber-300 border-amber-700/60';
        } else if (status === 'cod') {
            badge.className += ' bg-blue-950 text-blue-300 border-blue-700/60';
        } else {
            badge.className += ' bg-rose-950 text-rose-300 border-rose-700/60';
        }
        badge.textContent = status;
    };

    window.updateModalAttendanceBadge = function(isPickedUp, pickedUpBy) {
        var attendanceBadge = document.getElementById('dm_attendance_badge');
        var pickedText = document.getElementById('dm_picked_up_by_text');
        var isPicked = (isPickedUp == 1 || isPickedUp === true || isPickedUp === '1');
        if (attendanceBadge) {
            if (isPicked) {
                attendanceBadge.innerHTML = '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-xs font-bold bg-blue-950 text-blue-300 border border-blue-700/60"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>Picked Up</span>';
            } else {
                attendanceBadge.innerHTML = '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-xs font-medium bg-slate-800 text-slate-400 border border-slate-700">Not Picked Up</span>';
            }
        }
        if (pickedText) {
            if (isPicked && pickedUpBy) {
                pickedText.textContent = 'Diambil oleh: ' + pickedUpBy;
                pickedText.classList.remove('hidden');
            } else {
                pickedText.textContent = '';
                pickedText.classList.add('hidden');
            }
        }
    };

    window.toggleModalPaymentQuickDropdown = function(e) {
        if (e) e.stopPropagation();
        var dd = document.getElementById('dm_payment_dropdown');
        if (dd) dd.classList.toggle('hidden');
    };

    window.quickChangePaymentFromModal = function(newStatus) {
        if (!currentParticipantData) return;
        var dd = document.getElementById('dm_payment_dropdown');
        if (dd) dd.classList.add('hidden');
        
        var trxId = currentParticipantData.transaction_id;
        if (!trxId) {
            alert('ID Transaksi tidak ditemukan');
            return;
        }
        var url = '{{ url("eo/events/" . $event->id . "/transactions") }}/' + trxId + '/payment-status';
        var tokenMeta = document.querySelector('meta[name="csrf-token"]');
        var csrf = tokenMeta ? tokenMeta.getAttribute('content') : '';

        fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ payment_status: newStatus })
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res && res.success) {
                currentParticipantData.payment_status = newStatus;
                if (newStatus === 'failed' || newStatus === 'expired') {
                    currentParticipantData.isApproved = 0;
                    currentParticipantData.status = 'cancelled';
                }
                updateModalPaymentBadge(newStatus);
                if (typeof updateDetailApprovalUI === 'function') {
                    updateDetailApprovalUI(currentParticipantData);
                }
                setValue('edit_payment_status', newStatus);
                var p = (typeof window.currentParticipantsPage !== 'undefined') ? window.currentParticipantsPage : 1;
                if (typeof window.fetchParticipants === 'function') {
                    window.fetchParticipants(p);
                }
            } else {
                alert((res && res.message) ? res.message : 'Gagal merubah payment status');
            }
        })
        .catch(function(err) {
            console.error('quickChangePaymentFromModal error:', err);
            alert('Terjadi kesalahan network');
        });
    };

    window.reverifyMidtransFromModal = function(btn) {
        if (!currentParticipantData || !currentParticipantData.transaction_id) return;
        var trxId = currentParticipantData.transaction_id;
        var url = '{{ url("eo/events/" . $event->id . "/transactions") }}/' + trxId + '/midtrans-status';
        var origText = btn ? btn.textContent : 'Cek Midtrans';
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Mengecek...';
        }

        fetch(url, {
            method: 'GET',
            headers: { 'Accept': 'application/json' }
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (btn) {
                btn.disabled = false;
                btn.textContent = origText;
            }
            if (!res || !res.success) {
                alert((res && res.message) ? res.message : 'Gagal mengecek status ke Midtrans.');
                return;
            }
            var mtSt = String(res.midtrans_transaction_status || '').toLowerCase();
            currentParticipantData.midtrans_transaction_status = mtSt;
            if (res.payment_status) {
                currentParticipantData.payment_status = res.payment_status;
                updateModalPaymentBadge(res.payment_status);
                setValue('edit_payment_status', res.payment_status);
            }
            var mtBadgeEl = document.getElementById('dm_midtrans_verify_badge');
            if (mtSt === 'settlement' || mtSt === 'capture') {
                if (mtBadgeEl) {
                    mtBadgeEl.className = 'inline-flex items-center px-2 py-0.5 rounded text-[11px] font-mono font-bold bg-lime-950 text-lime-300 border border-lime-800';
                    mtBadgeEl.textContent = 'VALID (' + mtSt.toUpperCase() + ')';
                }
                if (btn) btn.classList.add('hidden');
                alert('Terverifikasi! Status di Midtrans: ' + mtSt.toUpperCase() + '.');
            } else {
                if (mtBadgeEl) {
                    mtBadgeEl.className = 'inline-flex items-center px-2 py-0.5 rounded text-[11px] font-mono font-bold bg-amber-950 text-amber-300 border border-amber-700';
                    mtBadgeEl.textContent = (mtSt ? mtSt.toUpperCase() : 'BELUM VALID') + ' (BELUM SETTLED)';
                }
                alert('Status asli di Midtrans: ' + (mtSt ? mtSt.toUpperCase() : 'TIDAK DITEMUKAN') + (res.sync_message ? ' (' + res.sync_message + ')' : '') + '. Jika peserta bayar tunai/transfer langsung, klik Edit lalu ubah Payment Method ke Transfer Manual / Input Manual.');
            }
            var p = (typeof window.currentParticipantsPage !== 'undefined') ? window.currentParticipantsPage : 1;
            if (typeof window.fetchParticipants === 'function') {
                window.fetchParticipants(p);
            }
        })
        .catch(function(err) {
            console.error('reverifyMidtransFromModal error:', err);
            if (btn) {
                btn.disabled = false;
                btn.textContent = origText;
            }
            alert('Terjadi kesalahan jaringan saat menghubungi Midtrans.');
        });
    };

    window.quickTogglePickupFromModal = function() {
        if (!currentParticipantData) return;
        var currentIsPicked = (currentParticipantData.is_picked_up == 1 || currentParticipantData.is_picked_up === true || currentParticipantData.is_picked_up === '1');
        var newIsPicked = currentIsPicked ? 0 : 1;
        var participantId = currentParticipantData.id;
        var runnerName = currentParticipantData.name || '';
        var pickedBy = newIsPicked ? (currentParticipantData.picked_up_by || runnerName) : '';

        if (newIsPicked) {
            var promptVal = prompt('Masukkan nama pengambil race pack:', pickedBy);
            if (promptVal === null) return;
            pickedBy = promptVal.trim() || runnerName;
        }

        var url = `{{ url('/eo/events/' . $event->id . '/participants') }}/${participantId}/status`;
        var tokenMeta = document.querySelector('meta[name="csrf-token"]');
        var csrf = tokenMeta ? tokenMeta.getAttribute('content') : '';

        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                is_picked_up: newIsPicked,
                picked_up_by: pickedBy
            })
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res && res.success) {
                currentParticipantData.is_picked_up = newIsPicked;
                currentParticipantData.picked_up_by = pickedBy;
                updateModalAttendanceBadge(newIsPicked, pickedBy);
                setValue('edit_is_picked_up', newIsPicked ? '1' : '0');
                setValue('edit_picked_up_by', pickedBy);
                toggleEditPickedUpByField();
                var p = (typeof window.currentParticipantsPage !== 'undefined') ? window.currentParticipantsPage : 1;
                if (typeof window.fetchParticipants === 'function') {
                    window.fetchParticipants(p);
                }
            } else {
                alert((res && res.message) ? res.message : 'Gagal update status pengambilan');
            }
        })
        .catch(function(err) {
            console.error('quickTogglePickupFromModal error:', err);
            alert('Terjadi kesalahan network');
        });
    };

    function setValue(id, val) {
        var el = document.getElementById(id);
        if(el) el.value = (val === null || val === undefined) ? '' : val;
    }

    function formatDateId(dob) {
        if (!dob) return '-';
        try {
            var s = String(dob).trim();
            if (/^\d{4}-\d{2}-\d{2}/.test(s)) s = s.substring(0, 10);
            var parts = s.split('-');
            var date;
            if (parts.length === 3 && parts[0].length === 4) {
                date = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
            } else {
                date = new Date(s);
            }
            if (isNaN(date.getTime())) return String(dob);
            return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }).format(date);
        } catch (e) {
            return String(dob);
        }
    }

    function cancelEdit() {
        toggleEditMode(false);
        if (currentParticipantData) {
            populateEditForm();
        }
    }

    function toggleEditMode(show) {
        var viewModes = document.querySelectorAll('.view-mode');
        var editModes = document.querySelectorAll('.edit-mode');
        
        if (show) {
            populateEditForm(); // Ensure data is loaded
            viewModes.forEach(el => el.classList.add('hidden'));
            editModes.forEach(el => el.classList.remove('hidden'));
            document.getElementById('btn_edit_participant').classList.add('hidden');
        } else {
            viewModes.forEach(el => el.classList.remove('hidden'));
            editModes.forEach(el => el.classList.add('hidden'));
            document.getElementById('btn_edit_participant').classList.remove('hidden');
            document.getElementById('edit_notification').innerHTML = '';
            document.getElementById('edit_notification').classList.add('hidden');
        }
    }

    function saveParticipant() {
        var id = document.getElementById('edit_id').value;
        if (!id) return;

        var notification = document.getElementById('edit_notification');
        notification.classList.add('hidden');
        notification.innerHTML = '';

        // Collect Form Data
        var formData = {
            name: document.getElementById('edit_name').value.trim(),
            bib_name: document.getElementById('edit_bib_name') ? document.getElementById('edit_bib_name').value.trim() : '',
            email: document.getElementById('edit_email').value.trim(),
            phone: document.getElementById('edit_phone').value.trim(),
            id_card: document.getElementById('edit_id_card').value.trim(),
            emergency_contact_name: document.getElementById('edit_emergency_contact_name').value.trim(),
            emergency_contact_number: document.getElementById('edit_emergency_contact_number').value.trim(),
            emergency_contact_relation: document.getElementById('edit_emergency_contact_relation') ? document.getElementById('edit_emergency_contact_relation').value.trim() : '',
            gender: document.getElementById('edit_gender').value,
            date_of_birth: document.getElementById('edit_date_of_birth').value,
            address: document.getElementById('edit_address').value.trim(),
            city: document.getElementById('edit_city').value.trim(),
            province: document.getElementById('edit_province').value.trim(),
            postal_code: document.getElementById('edit_postal_code').value.trim(),
            is_picked_up: document.getElementById('edit_is_picked_up') ? document.getElementById('edit_is_picked_up').value : '0',
            picked_up_by: document.getElementById('edit_picked_up_by') ? document.getElementById('edit_picked_up_by').value.trim() : '',
            payment_status: document.getElementById('edit_payment_status') ? document.getElementById('edit_payment_status').value : '',
            payment_gateway: document.getElementById('edit_payment_gateway') ? document.getElementById('edit_payment_gateway').value : '',
            race_category_id: document.getElementById('edit_race_category_id').value,
            bib_number: document.getElementById('edit_bib_number').value.trim(),
            jersey_size: document.getElementById('edit_jersey_size').value.trim(),
            blood_type: document.getElementById('edit_blood_type').value,
            medical_history: document.getElementById('edit_medical_history') ? document.getElementById('edit_medical_history').value.trim() : '',
            strava_url: document.getElementById('edit_strava_url').value.trim(),
            target_time: document.getElementById('edit_target_time').value.trim(),
            coupon_id: document.getElementById('edit_coupon_id').value,
            pic_name: document.getElementById('edit_pic_name').value.trim(),
            pic_phone: document.getElementById('edit_pic_phone').value.trim(),
            pic_email: document.getElementById('edit_pic_email').value.trim(),
            notes: document.getElementById('edit_notes').value.trim()
        };

        // Client-side Validation
        var errors = [];
        if (!formData.name) errors.push('Nama wajib diisi');
        if (!formData.email) errors.push('Email wajib diisi');
        else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(formData.email)) errors.push('Format email tidak valid');
        
        if (!formData.phone) errors.push('Nomor telepon wajib diisi');
        else if (formData.phone.length < 8) errors.push('Nomor telepon minimal 8 digit');
        
        if (!formData.gender) errors.push('Jenis kelamin wajib dipilih');
        if (!formData.race_category_id) errors.push('Kategori lomba wajib dipilih');

        var addonsPayload = collectEditAddonsPayload();
        if (addonsPayload === null) {
            errors.push('Format Addons JSON tidak valid');
        } else if (!Array.isArray(addonsPayload)) {
            errors.push('Addons harus berupa array JSON');
        } else if (addonsPayload.length > 50) {
            errors.push('Addons maksimal 50 item');
        }
        formData.addons = Array.isArray(addonsPayload) ? addonsPayload : [];

        if (errors.length > 0) {
            notification.className = 'px-6 pt-4 text-sm text-red-400 font-bold';
            notification.innerHTML = '<div class="bg-red-900/30 border border-red-500/30 p-3 rounded-lg"><ul class="list-disc list-inside">' + 
                errors.map(e => '<li>' + e + '</li>').join('') + 
                '</ul></div>';
            notification.classList.remove('hidden');
            return;
        }

        var btn = document.querySelector('button[onclick="saveParticipant()"]');
        var originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<svg class="w-4 h-4 animate-spin mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6.366 2.634l-.707.707M20 12h-1m-2.634 6.366l-.707-.707M12 20v-1m-6.366-2.634l.707-.707M4 12H3m2.634-6.366l.707-.707" /></svg> Saving...';

        var tokenMeta = document.querySelector('meta[name="csrf-token"]');
        var csrf = tokenMeta ? tokenMeta.getAttribute('content') : '';
        var url = '{{ url("eo/events/" . $event->id . "/participants") }}/' + id;

        fetch(url, {
            method: 'PUT',
            headers: { 
                'X-CSRF-TOKEN': csrf, 
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(formData)
        })
        .then(function(r){ return r.json(); })
        .then(function(res){
            if (res.success) {
                // Update Current Data for Cancel/Restore
                if (currentParticipantData) {
                    Object.assign(currentParticipantData, {
                        name: res.data.name,
                        email: res.data.email,
                        phone: res.data.phone,
                        id_card: res.data.id_card,
                        emergency_contact_name: res.data.emergency_contact_name,
                        emergency_contact_number: res.data.emergency_contact_number,
                        gender: res.data.gender,
                        date_of_birth: res.data.date_of_birth,
                        address: res.data.address,
                        city: res.data.city,
                        province: res.data.province,
                        postal_code: res.data.postal_code,
                        race_category_id: res.data.race_category_id,
                        category: res.data.category_name,
                        bib_number: res.data.bib_number,
                        jersey_size: res.data.jersey_size,
                        blood_type: res.data.blood_type,
                        target_time: res.data.target_time,
                        age_group: res.data.age_group,
                        is_picked_up: res.data.is_picked_up,
                        picked_up_by: res.data.picked_up_by,
                        payment_status: res.data.payment_status || (currentParticipantData ? currentParticipantData.payment_status : 'pending'),
                        final_amount: (typeof res.data.final_amount !== 'undefined') ? res.data.final_amount : (currentParticipantData ? currentParticipantData.final_amount : 0),
                        coupon_id: res.data.coupon_id,
                        coupon_code: res.data.coupon_code,
                        pic_name: res.data.pic_name,
                        pic_phone: res.data.pic_phone,
                        pic_email: res.data.pic_email,
                        addons: res.data.addons,
                        notes: res.data.notes
                    });
                }

                // Update Row instantly in table view
                if (currentParticipantRow) {
                    var oldData = {};
                    try {
                        oldData = JSON.parse(currentParticipantRow.dataset.json || '{}');
                    } catch(e){}
                    var mergedData = Object.assign({}, oldData, currentParticipantData);
                    currentParticipantRow.dataset.json = JSON.stringify(mergedData);

                    var cells = currentParticipantRow.querySelectorAll('td');
                    if (cells && cells.length >= 13) {
                        var genderLabel = mergedData.gender ? (mergedData.gender.charAt(0).toUpperCase() + mergedData.gender.slice(1)) : '-';
                        var regDate = '';
                        if (mergedData.created_at) {
                            try {
                                var parsedDate = new Date(mergedData.created_at);
                                if (!isNaN(parsedDate.getTime())) {
                                    regDate = new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short' }).format(parsedDate);
                                }
                            } catch(e){}
                        }
                        if (!regDate && oldData.created_at) {
                            regDate = oldData.created_at;
                            if (regDate.length > 10) regDate = regDate.substring(0, 10);
                        }
                        cells[1].innerHTML = '<div class="font-medium text-white">'+ mergedData.name +'</div>'+
                            '<div class="text-xs text-slate-500 mb-1">'+ genderLabel +' • Reg: '+ (regDate || '-') +'</div>'+
                            '<div class="text-xs text-slate-400">'+ (mergedData.email || '') +'</div>'+
                            '<div class="text-xs text-slate-400">'+ (mergedData.phone || '') +'</div>';

                        cells[2].textContent = mergedData.id_card || '-';

                        cells[3].innerHTML = '<div class="text-sm text-white">'+ (mergedData.pic_name || '-') +'</div>'+
                            '<div class="text-xs text-slate-400">'+ (mergedData.pic_phone || '-') +'</div>';

                        cells[4].textContent = mergedData.notes || '-';

                        var jerseyBadge = cells[5].querySelector('span');
                        if (jerseyBadge) {
                            jerseyBadge.textContent = mergedData.jersey_size || '-';
                        }

                        var bloodBadge = cells[6].querySelector('span');
                        if (bloodBadge) {
                            bloodBadge.textContent = mergedData.blood_type || '-';
                        }

                        if (typeof renderAddonsCell === 'function') {
                            cells[7].innerHTML = renderAddonsCell(mergedData.addons);
                        }

                        cells[8].innerHTML = '<div class="flex flex-col gap-1">'+
                            '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-700 text-slate-200 w-fit">'+ (mergedData.category || '-') +'</span>'+
                            '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-yellow-900/30 text-yellow-400 border border-yellow-500/30 w-fit">BIB: '+ (mergedData.bib_number || 'N/A') +'</span>'+
                            '</div>';

                        var ageBadge = cells[9].querySelector('span');
                        if (ageBadge) {
                            ageBadge.textContent = mergedData.age_group || '-';
                        }

                        var couponHtml = '<span class="text-xs text-slate-500 italic">-</span>';
                        if (mergedData.coupon_code) {
                            couponHtml = '<div class="text-xs text-yellow-400 font-bold flex items-center gap-1" title="Coupon Used">' +
                                '<svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" /></svg>' +
                                '<span class="font-mono font-bold">' + mergedData.coupon_code + '</span></div>';
                        }
                        var couponCell = currentParticipantRow.querySelector('.col-coupon');
                        if (couponCell) couponCell.innerHTML = couponHtml;

                        var pickedBadge = '';
                        if (mergedData.is_picked_up) {
                            pickedBadge = '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-900/30 text-blue-400 border border-blue-500/30"><svg class="w-3 h-3 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>Picked Up</span>';
                        } else {
                            pickedBadge = '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-700 text-slate-400 border border-slate-600">Not Picked Up</span>';
                        }
                        cells[12].innerHTML = pickedBadge;
                    }
                }

                // Sync coupon, PIC, payment_status, and final_amount to sibling rows sharing the same transaction_id
                if (res.data.transaction_id) {
                    var siblingCouponHtml = '<span class="text-xs text-slate-500 italic">-</span>';
                    if (res.data.coupon_code) {
                        siblingCouponHtml = '<div class="text-xs text-yellow-400 font-bold flex items-center gap-1" title="Coupon Used">' +
                            '<svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" /></svg>' +
                            '<span class="font-mono font-bold">' + res.data.coupon_code + '</span></div>';
                    }
                    document.querySelectorAll('#participantsTableBody tr[data-json]').forEach(function(tr) {
                        if (tr === currentParticipantRow) return;
                        try {
                            var rowObj = JSON.parse(tr.dataset.json || '{}');
                            if (Number(rowObj.transaction_id) !== Number(res.data.transaction_id)) return;
                            rowObj.coupon_id = res.data.coupon_id;
                            rowObj.coupon_code = res.data.coupon_code;
                            rowObj.pic_name = res.data.pic_name;
                            rowObj.pic_phone = res.data.pic_phone;
                            rowObj.pic_email = res.data.pic_email;
                            if (res.data.payment_status) rowObj.payment_status = res.data.payment_status;
                            if (typeof res.data.final_amount !== 'undefined') rowObj.final_amount = res.data.final_amount;
                            tr.dataset.json = JSON.stringify(rowObj);
                            var cCell = tr.querySelector('.col-coupon');
                            if (cCell) cCell.innerHTML = siblingCouponHtml;
                            var picCell = tr.querySelector('.col-pic_info');
                            if (picCell) {
                                picCell.innerHTML = '<div class="text-sm text-white">' + (res.data.pic_name || '-') + '</div>' +
                                    '<div class="text-xs text-slate-400">' + (res.data.pic_phone || '-') + '</div>';
                            }
                        } catch (e) {}
                    });
                }


                // Update View Mode Data
                document.getElementById('dm_name').textContent = res.data.name;
                document.getElementById('dm_email').textContent = res.data.email;
                document.getElementById('dm_phone').textContent = res.data.phone;
                document.getElementById('dm_id_card').textContent = res.data.id_card || '-';
                document.getElementById('dm_emergency_contact_name').textContent = res.data.emergency_contact_name || '-';
                document.getElementById('dm_emergency_contact_number').textContent = res.data.emergency_contact_number || '-';
                var dmRelEl = document.getElementById('dm_emergency_contact_relation');
                if (dmRelEl) dmRelEl.textContent = res.data.emergency_contact_relation || '-';
                document.getElementById('dm_gender').textContent = res.data.gender ? (res.data.gender.charAt(0).toUpperCase() + res.data.gender.slice(1)) : '-';
                document.getElementById('dm_dob').textContent = formatDateId(res.data.date_of_birth);
                document.getElementById('dm_address').textContent = res.data.address || '-';
                document.getElementById('dm_city').textContent = res.data.city || '-';
                document.getElementById('dm_province').textContent = res.data.province || '-';
                document.getElementById('dm_postal_code').textContent = res.data.postal_code || '';
                
                // Race Info Updates
                document.getElementById('dm_category').textContent = res.data.category_name;
                document.getElementById('dm_bib').textContent = res.data.bib_number || '-';
                var dmBibNameEl = document.getElementById('dm_bib_name');
                if (dmBibNameEl) dmBibNameEl.textContent = res.data.bib_name || '-';
                document.getElementById('dm_jersey').textContent = res.data.jersey_size || '-';
                document.getElementById('dm_blood_type').textContent = res.data.blood_type || '-';
                var dmMedEl = document.getElementById('dm_medical_history');
                if (dmMedEl) dmMedEl.textContent = res.data.medical_history || '-';
                document.getElementById('dm_target_time').textContent = res.data.target_time || '-';
                document.getElementById('dm_age_group').textContent = res.data.age_group || '-';

                document.getElementById('dm_pic_name').textContent = res.data.pic_name || '-';
                document.getElementById('dm_pic_phone').textContent = res.data.pic_phone || '-';
                document.getElementById('dm_pic_email').textContent = res.data.pic_email || '-';
                document.getElementById('dm_notes').textContent = res.data.notes || '-';
                
                // Update Attendance Badge
                updateModalAttendanceBadge(res.data.is_picked_up, res.data.picked_up_by);
                
                // Update Payment Status Badge
                if (res.data.payment_status) {
                    updateModalPaymentBadge(res.data.payment_status);
                    if (res.data.payment_status === 'failed' || res.data.payment_status === 'expired') {
                        currentParticipantData.isApproved = 0;
                        currentParticipantData.status = 'cancelled';
                    }
                    if (typeof updateDetailApprovalUI === 'function') {
                        updateDetailApprovalUI(currentParticipantData);
                    }
                }
                
                // Update Coupon View
                var couponEl = document.getElementById('dm_coupon');
                if (res.data.coupon_code) {
                    couponEl.innerHTML = '<span class="text-yellow-400 font-bold">' + res.data.coupon_code + '</span>';
                } else {
                    couponEl.textContent = '-';
                }

                var addonsContainer = document.getElementById('dm_addons');
                if (res.data.addons && res.data.addons.length > 0) {
                    addonsContainer.innerHTML = res.data.addons.map(function(a){
                        var name = (a && (a.name || a['name'])) || '-';
                        var value = (a && (a.value || a['value'] || a.price || a['price'])) || '-';
                        return '<div class="flex justify-between text-sm"><span class="text-slate-400">'+name+'</span><span class="text-white">'+value+'</span></div>';
                    }).join('');
                } else {
                    addonsContainer.innerHTML = '<div class="text-slate-500 text-sm italic">No additional data</div>';
                }

                // Show Success Message
                notification.className = 'px-6 pt-4 text-sm text-green-400 font-bold';
                notification.innerHTML = '<div class="bg-green-900/30 border border-green-500/30 p-3 rounded-lg flex items-center gap-2"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg> ' + res.message + '</div>';
                notification.classList.remove('hidden');

                // Switch back to view mode after delay
                setTimeout(function(){
                    toggleEditMode(false);
                    // Reload table data
                    fetchParticipants();
                }, 1500);

            } else {
                // Show Error Message
                notification.className = 'px-6 pt-4 text-sm text-red-400 font-bold';
                notification.innerHTML = '<div class="bg-red-900/30 border border-red-500/30 p-3 rounded-lg">' + (res.message || 'Gagal menyimpan perubahan') + '</div>';
                notification.classList.remove('hidden');
            }
        })
        .catch(function(err){ 
            console.error(err);
            notification.className = 'px-6 pt-4 text-sm text-red-400 font-bold';
            notification.innerHTML = '<div class="bg-red-900/30 border border-red-500/30 p-3 rounded-lg">Terjadi kesalahan sistem</div>';
            notification.classList.remove('hidden');
        })
        .finally(function(){
            btn.disabled = false;
            btn.innerHTML = originalText;
        });
    }

    function openDetailModalFromRow(tr) {
        var data = JSON.parse(tr.dataset.json);
        currentParticipantData = data; // Store for cancel restore
        currentParticipantRow = tr;
        
        // Reset Edit Mode
        toggleEditMode(false);
        document.getElementById('edit_notification').classList.add('hidden');
        document.getElementById('edit_id').value = data.id;

        // Populate Registration Number & Participant ID
        var regNo = data.public_ref || ('REG-' + (data.transaction_id || data.id));
        var refEl = document.getElementById('dm_public_ref');
        if (refEl) refEl.textContent = regNo;
        var refTrxEl = document.getElementById('dm_public_ref_trx');
        if (refTrxEl) refTrxEl.textContent = regNo;
        var pIdEl = document.getElementById('dm_participant_id');
        if (pIdEl) pIdEl.textContent = '#' + data.id;

        // Populate Personal Info
        document.getElementById('dm_name').textContent = data.name;
        
        // Populate Photo (COD / Biometrics)
        var photoImg = document.getElementById('dm_photo_img');
        var photoEmpty = document.getElementById('dm_photo_empty');
        var photoLink = document.getElementById('dm_photo_link');
        var photoBadge = document.getElementById('dm_photo_badge');
        var photoHelp = document.getElementById('dm_photo_help');
        var photoViewBtn = document.getElementById('dm_photo_view_btn');

        if (photoImg && photoEmpty) {
            if (data.photo) {
                photoImg.src = data.photo;
                photoImg.classList.remove('hidden');
                photoEmpty.classList.add('hidden');
                if (photoLink) {
                    photoLink.href = data.photo;
                    photoLink.classList.remove('hidden');
                }
                if (photoViewBtn) photoViewBtn.classList.remove('hidden');
                if (photoBadge) {
                    photoBadge.textContent = 'Foto Tersedia';
                    photoBadge.className = 'text-[10px] font-bold px-2 py-0.5 rounded bg-green-950 text-green-300 border border-green-800';
                }
                if (photoHelp) photoHelp.textContent = 'Foto verifikasi identitas / COD saat registrasi.';
            } else {
                photoImg.src = '';
                photoImg.classList.add('hidden');
                photoEmpty.classList.remove('hidden');
                if (photoLink) {
                    photoLink.href = '#';
                    photoLink.classList.add('hidden');
                }
                if (photoViewBtn) photoViewBtn.classList.add('hidden');
                if (photoBadge) {
                    photoBadge.textContent = 'Tidak Ada Foto';
                    photoBadge.className = 'text-[10px] font-bold px-2 py-0.5 rounded bg-slate-800 text-slate-400 border border-slate-700';
                }
                if (photoHelp) photoHelp.textContent = 'Peserta tidak mengunggah foto wajah / identitas.';
            }
        }
        
        document.getElementById('dm_id_card').textContent = data.id_card || '-';
        
        document.getElementById('dm_gender').textContent = data.gender_label || (data.gender ? (data.gender.charAt(0).toUpperCase() + data.gender.slice(1)) : '-');
        
        document.getElementById('dm_dob').textContent = formatDateId(data.date_of_birth);
        
        document.getElementById('dm_email').textContent = data.email;
        
        document.getElementById('dm_phone').textContent = data.phone;

        document.getElementById('dm_emergency_contact_name').textContent = data.emergency_contact_name || '-';
        document.getElementById('dm_emergency_contact_number').textContent = data.emergency_contact_number || '-';
        var dmRelOpenEl = document.getElementById('dm_emergency_contact_relation');
        if (dmRelOpenEl) dmRelOpenEl.textContent = data.emergency_contact_relation || '-';
        
        document.getElementById('dm_age_group').textContent = data.age_group || '-';
        document.getElementById('dm_notes').textContent = data.notes || '-';

        // Populate Address Info
        document.getElementById('dm_address').textContent = data.address || '-';
        
        document.getElementById('dm_city').textContent = data.city || '-';
        
        document.getElementById('dm_province').textContent = data.province || '-';
        
        document.getElementById('dm_postal_code').textContent = data.postal_code || '';

        // Attendance / Picked Up Status
        updateModalAttendanceBadge(data.is_picked_up, data.picked_up_by);

        // Populate Race Info
        document.getElementById('dm_category').textContent = data.category;
        
        document.getElementById('dm_bib').textContent = data.bib_number || '-';
        var dmBibNameOpenEl = document.getElementById('dm_bib_name');
        if (dmBibNameOpenEl) dmBibNameOpenEl.textContent = data.bib_name || '-';
        
        document.getElementById('dm_jersey').textContent = data.jersey_size || '-';
        document.getElementById('dm_blood_type').textContent = data.blood_type || '-';
        var dmMedOpenEl = document.getElementById('dm_medical_history');
        if (dmMedOpenEl) dmMedOpenEl.textContent = data.medical_history || '-';
        document.getElementById('dm_target_time').textContent = data.target_time || '-';
        
        var stravaEl = document.getElementById('dm_strava_url');
        if (stravaEl) {
            if (data.strava_url) {
                stravaEl.innerHTML = '<a href="' + data.strava_url + '" target="_blank" rel="noopener noreferrer" class="text-orange-400 hover:text-orange-300 underline break-all flex items-center gap-1.5 font-medium"><i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i> ' + data.strava_url + '</a>';
            } else {
                stravaEl.textContent = '-';
            }
        }
        
        // Populate Inputs (Initial)
        populateEditForm();
        
        // Populate PIC Info
        document.getElementById('dm_pic_name').textContent = data.pic_name;
        document.getElementById('dm_pic_phone').textContent = data.pic_phone;
        document.getElementById('dm_pic_email').textContent = data.pic_email;

        // Populate Transaction Info
        document.getElementById('dm_trx_date').textContent = data.transaction_date;
        var gwRaw = String(data.payment_gateway || data.payment_method || '-').toLowerCase().trim();
        var gwMap = {
            midtrans: 'Midtrans',
            moota: 'Moota',
            manual_transfer: 'Transfer Bank Manual',
            manual: 'Input Manual (EO/Admin)',
            manual_csv: 'Manual CSV',
            cod: 'COD',
            free: 'Gratis'
        };
        var gwText = gwMap[gwRaw] || String(data.payment_method || '-').replace(/_/g, ' ');
        var chRaw = String(data.payment_channel || '').trim();
        document.getElementById('dm_payment_method').textContent = (chRaw && chRaw.toLowerCase() !== gwRaw)
            ? (gwText + ' (' + chRaw.replace(/_/g, ' ').toUpperCase() + ')')
            : gwText;

        var mtBadgeEl = document.getElementById('dm_midtrans_verify_badge');
        var mtCheckBtn = document.getElementById('dm_check_midtrans_btn');
        if (mtBadgeEl && mtCheckBtn) {
            var mOrder = String(data.midtrans_order_id || '').trim();
            var mMode = String(data.midtrans_mode || 'production').toLowerCase().trim();
            var mSt = String(data.midtrans_transaction_status || '').toLowerCase().trim();
            var mAmt = Number(data.final_amount || 0);
            var isSbx = (mMode === 'sandbox') || mOrder.indexOf('EVENT-SBX-') === 0 || mOrder.indexOf('TEST-') === 0;
            var isSettled = (gwRaw === 'midtrans' && mAmt > 0 && !isSbx && mOrder !== '' && (mSt === 'settlement' || mSt === 'capture'));

            if (gwRaw === 'midtrans' && mAmt > 0) {
                mtBadgeEl.classList.remove('hidden');
                if (isSettled) {
                    mtBadgeEl.className = 'inline-flex items-center px-2 py-0.5 rounded text-[11px] font-mono font-bold bg-lime-950 text-lime-300 border border-lime-800';
                    mtBadgeEl.textContent = 'VALID (' + mSt.toUpperCase() + ')';
                    mtCheckBtn.classList.add('hidden');
                } else {
                    mtBadgeEl.className = 'inline-flex items-center px-2 py-0.5 rounded text-[11px] font-mono font-bold bg-amber-950 text-amber-300 border border-amber-700';
                    mtBadgeEl.textContent = isSbx
                        ? 'SANDBOX'
                        : (mOrder === '' ? 'NO ORDER ID' : (mSt ? mSt.toUpperCase() + ' (BELUM SETTLED)' : 'BELUM VALID'));
                    if (mOrder !== '' && !isSbx) {
                        mtCheckBtn.classList.remove('hidden');
                    } else {
                        mtCheckBtn.classList.add('hidden');
                    }
                }
            } else {
                mtBadgeEl.classList.add('hidden');
                mtCheckBtn.classList.add('hidden');
            }
        }
        
        var paymentAmountEl = document.getElementById('dm_payment_amount');
        if (paymentAmountEl) {
            var payAmtVal = Number(data.final_amount || 0);
            paymentAmountEl.textContent = 'Rp ' + Math.round(payAmtVal).toLocaleString('id-ID');
        }

        // Manual Transfer Unique Code & Total Amount
        var manualBox = document.getElementById('dm_manual_transfer_info');
        var uniqueCodeEl = document.getElementById('dm_unique_code');
        var finalAmountEl = document.getElementById('dm_final_amount');
        if (manualBox && uniqueCodeEl && finalAmountEl) {
            if (data.payment_method === 'manual_transfer' || data.unique_code) {
                uniqueCodeEl.textContent = data.unique_code ? ('+' + data.unique_code) : '-';
                finalAmountEl.textContent = data.final_amount ? ('Rp ' + Number(data.final_amount).toLocaleString('id-ID')) : '-';
                manualBox.classList.remove('hidden');
            } else {
                manualBox.classList.add('hidden');
            }
        }

        // Bukti Transfer Section
        var proofSection = document.getElementById('dm_proof_section');
        var proofImg = document.getElementById('dm_proof_img');
        var proofTime = document.getElementById('dm_proof_uploaded_at');
        var proofNotes = document.getElementById('dm_proof_notes');
        if (proofSection && proofImg) {
            if (data.payment_proof) {
                proofImg.src = data.payment_proof;
                if (proofTime) proofTime.textContent = data.payment_proof_uploaded_at ? ('Diunggah: ' + data.payment_proof_uploaded_at) : '';
                if (proofNotes) proofNotes.textContent = data.proof_notes ? ('Catatan: ' + data.proof_notes) : 'Tidak ada catatan tambahan.';
                proofSection.classList.remove('hidden');
            } else {
                proofImg.src = '';
                proofSection.classList.add('hidden');
            }
        }

        var couponEl = document.getElementById('dm_coupon');
        if (data.coupon_code) {
            couponEl.innerHTML = '<span class="text-yellow-400 font-bold">' + data.coupon_code + '</span>';
        } else {
            couponEl.textContent = '-';
        }
        couponEl.parentElement.classList.remove('hidden');
        
        // Payment Status Badge
        updateModalPaymentBadge(data.payment_status);
        var ddPayment = document.getElementById('dm_payment_dropdown');
        if (ddPayment) ddPayment.classList.add('hidden');

        // Populate Addons
        var addonsContainer = document.getElementById('dm_addons');
        if (data.addons && data.addons.length > 0) {
            addonsContainer.innerHTML = data.addons.map(function(a){
                return '<div class="flex justify-between text-sm"><span class="text-slate-400">'+a.name+'</span><span class="text-white">'+(a.value||'-')+'</span></div>';
            }).join('');
        } else {
            addonsContainer.innerHTML = '<div class="text-slate-500 text-sm italic">No additional data</div>';
        }

        // Update Approval UI in Detail Modal
        updateDetailApprovalUI(data);

        // Set participant ID for resend email button
        var btnResend = document.getElementById('btn_resend_email');
        if(btnResend) {
            btnResend.dataset.participantId = data.id;
            btnResend.disabled = false;
            btnResend.innerHTML = '<svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg> Resend Email';
        }

        // Set participant ID for create user button
        var btnCreateUser = document.getElementById('btn_create_user');
        if(btnCreateUser) {
            btnCreateUser.dataset.participantId = data.id;
            btnCreateUser.disabled = false;
        }

        document.getElementById('detailModal').classList.remove('hidden');
    }

    function closeDetailModal() {
        document.getElementById('detailModal').classList.add('hidden');
    }

    function togglePickedByField() {
        const status = document.getElementById('pickup_status').value;
        const container = document.getElementById('picked_by_container');
        const input = document.getElementById('picked_up_by');
        
        if (status === '1') {
            container.classList.remove('hidden');
            input.required = true;
        } else {
            container.classList.add('hidden');
            input.required = false;
        }
    }

    document.getElementById('pickup_status').addEventListener('change', togglePickedByField);


    window.openPhotoViewer = function(src) {
        if (!src) return;
        var modal = document.getElementById('photoViewerModal');
        var img = document.getElementById('fullPhotoImg');
        var dl = document.getElementById('fullPhotoDownloadLink');
        if (modal && img) {
            img.src = src;
            if (dl) dl.href = src;
            modal.classList.remove('hidden');
        }
    };

    window.closePhotoViewer = function() {
        var modal = document.getElementById('photoViewerModal');
        var img = document.getElementById('fullPhotoImg');
        if (modal) modal.classList.add('hidden');
        if (img) img.src = '';
    };
    
</script>
@endpush
