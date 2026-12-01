<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Asset_sync extends Admin_Controller
{
    public function index()
    {
        if (is_post()) {
            $this->throttle(5);
            try {
                $s = (new AssetSync())->run();
                flash('success', 'Sinkronisasi selesai.');
            } catch (RuntimeException $e) {
                log_message('error', 'Sinkron aset: ' . $e->getMessage());
                flash('error', $e->getMessage());
            } catch (Throwable $e) {
                log_message('error', 'Sinkron aset: ' . $e->getMessage());
                flash('error', 'Sinkronisasi gagal karena kesalahan tak terduga. Tidak ada data yang diubah.');
            }
            return go('admin/asset_sync');
        }
        $configured = AssetSync::configured();
        $status = 'none';
        $counts = null;
        if ($configured) {
            $src = AssetSync::connect();
            $counts = $src ? AssetSync::portalCounts($src) : null;
            $status = $counts ? 'ok' : 'fail';
        }
        $sm = new SettingModel();
        $sum = json_decode((string) SettingModel::value('asset_sync_summary', ''), true);
        return $this->page('admin/asset_sync', [
            'title' => 'Sinkron Aset', 'active' => 'assetsync', 'configured' => $configured, 'status' => $status, 'counts' => $counts,
            'last' => SettingModel::value('asset_sync_at', ''), 'sum' => is_array($sum) ? $sum : null,
        ]);
    }
}
