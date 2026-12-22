<?php

declare(strict_types=1);

namespace App\Http\Controllers\Diet;

use App\Application\Diet\DownloadDietPlanPdf;
use App\Domain\Diet\Exceptions\DietPlanNotFound;
use App\Domain\Diet\Exceptions\DietPlanPdfMissing;
use App\Domain\Diet\Exceptions\InvalidDietPlanId;
use App\Domain\Diet\ValueObjects\DietPlanId;
use App\Domain\Household\Exceptions\NotHouseholdMember;
use App\Domain\Shared\ValueObjects\UserId;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

final class DownloadDietPlanPdfController extends Controller
{
    public function __invoke(int $dietPlan, DownloadDietPlanPdf $download): Response
    {
        try {
            $document = $download->handle(
                new UserId((int) Auth::id()),
                new DietPlanId($dietPlan),
            );
        } catch (NotHouseholdMember) {
            abort(403);
        } catch (DietPlanNotFound|DietPlanPdfMissing|InvalidDietPlanId) {
            abort(404);
        }

        return response($document->binary, 200, [
            'Content-Type' => $document->mime,
            'Content-Disposition' => 'attachment; filename="'.$document->filename.'"',
        ]);
    }
}
