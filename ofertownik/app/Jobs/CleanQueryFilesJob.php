<?php

namespace App\Jobs;

use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class CleanQueryFilesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // synchronizacja wyłączona w godzinach backupu
        if (now()->hour >= 1 && now()->hour < 3) {
            $this->log("Backup may be working, I sleep");
            return;
        }

        $this->log("Cleaning query files...");

        foreach ([
            ["temporary", "public/attachments/temp"],
            ["sent", "public/attachments"],
        ] as [$type, $path]) {
            foreach (Storage::allFiles($path) as $file) {
                if (Carbon::parse(Storage::lastModified($file))->gt(
                    now()->subHours(setting("old_query_files_hours_$type"))
                )) continue;
                $this->log("Deleting $file", "debug");
                Storage::delete($file);
            }

            foreach (Storage::allDirectories($path) as $dir) {
                if (count(Storage::files($dir))) continue;
                Storage::deleteDirectory($dir);
            }
        }

        $this->log("Done");
    }

    private function log($message, $lvl = "info", $context = [])
    {
        Log::$lvl("🧹 $message", $context);
    }
}
