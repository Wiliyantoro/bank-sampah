<?php

/*
 * File ini bagian dari OpenSID - Modul Bank Sampah
 *
 * @package   OpenSID
 * @author    Tim Pengembang OpenDesa
 * @copyright Hak Cipta 2016 - 2026 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license   http://www.gnu.org/licenses/gpl.html GPL V3
 */

namespace Modules\BankSampah\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi nasabah (D-004 — PRD aturan/optimasi-keamanan-controller.md).
 *
 * Dipanggil manual dari controller (`createFrom()` + `validate()`)
 * karena router hybrid inti (Luthier/CI3) tidak melakukan dependency
 * injection FormRequest ke argumen method controller.
 */
class MemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama'        => 'required|string|max:150',
            'no_hp'       => 'nullable|string|max:20',
            'alamat'      => 'nullable|string',
            // ID eksternal wajib ter-scope desa agar tidak bisa
            // dilink ke data penduduk/lokasi desa lain
            'penduduk_id' => 'nullable|integer|exists:tweb_penduduk,id,config_id,' . identitas('id'),
            'lokasi_id'   => 'nullable|integer|exists:bank_sampah_lokasi,id,config_id,' . identitas('id'),
            'aktif'       => 'nullable|boolean',
        ];
    }

    /**
     * Rules untuk update: no_member ditetapkan sistem dan tidak diubah saat edit.
     */
    public function updateRules(): array
    {
        return $this->rules();
    }
}
