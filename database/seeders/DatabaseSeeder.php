<?php

namespace Database\Seeders;

use Database\Seeders\Tables\AppointmentsTableSeeder;
use Database\Seeders\Tables\CategoriesTableSeeder;
use Database\Seeders\Tables\CategoryCoachTableSeeder;
use Database\Seeders\Tables\CategoryProviderTableSeeder;
use Database\Seeders\Tables\CoachApplicationsTableSeeder;
use Database\Seeders\Tables\CoachesTableSeeder;
use Database\Seeders\Tables\CompaniesTableSeeder;
use Database\Seeders\Tables\CompanyQuestionTableSeeder;
use Database\Seeders\Tables\ContestParticipantsTableSeeder;
use Database\Seeders\Tables\ContestProblemsTableSeeder;
use Database\Seeders\Tables\ContestsTableSeeder;
use Database\Seeders\Tables\ContestSubmissionsTableSeeder;
use Database\Seeders\Tables\ContestTeamsTableSeeder;
use Database\Seeders\Tables\ContestTeamUserTableSeeder;
use Database\Seeders\Tables\CountriesTableSeeder;
use Database\Seeders\Tables\GroupMembersTableSeeder;
use Database\Seeders\Tables\GroupsTableSeeder;
use Database\Seeders\Tables\LanguagesTableSeeder;
use Database\Seeders\Tables\ProfilesTableSeeder;
use Database\Seeders\Tables\ProviderApplicationsTableSeeder;
use Database\Seeders\Tables\ProviderAvailabilitiesTableSeeder;
use Database\Seeders\Tables\ProviderReviewsTableSeeder;
use Database\Seeders\Tables\ProvidersTableSeeder;
use Database\Seeders\Tables\QuestionLanguageTableSeeder;
use Database\Seeders\Tables\QuestionsTableSeeder;
use Database\Seeders\Tables\QuestionTagTableSeeder;
use Database\Seeders\Tables\SheetQuestionTableSeeder;
use Database\Seeders\Tables\SheetsTableSeeder;
use Database\Seeders\Tables\SubmissionsTableSeeder;
use Database\Seeders\Tables\TagsTableSeeder;
use Database\Seeders\Tables\TestCasesTableSeeder;
use Database\Seeders\Tables\TutorialsTableSeeder;
use Database\Seeders\Tables\UserSolvedQuestionsTableSeeder;
use Database\Seeders\Tables\UsersTableSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

//php artisan qablne:install

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            CountriesTableSeeder::class,
            CategoriesTableSeeder::class,
            TagsTableSeeder::class,
            CompaniesTableSeeder::class,
            LanguagesTableSeeder::class,
            UsersTableSeeder::class,
            ProfilesTableSeeder::class,
            ProvidersTableSeeder::class,
            CategoryProviderTableSeeder::class,
            ProviderAvailabilitiesTableSeeder::class,
            ProviderApplicationsTableSeeder::class,
            ProviderReviewsTableSeeder::class,
            CoachesTableSeeder::class,
            CategoryCoachTableSeeder::class,
            CoachApplicationsTableSeeder::class,
            QuestionsTableSeeder::class,
            QuestionTagTableSeeder::class,
            CompanyQuestionTableSeeder::class,
            QuestionLanguageTableSeeder::class,
            TestCasesTableSeeder::class,
            TutorialsTableSeeder::class,
            SubmissionsTableSeeder::class,
            UserSolvedQuestionsTableSeeder::class,
            AppointmentsTableSeeder::class,
            GroupsTableSeeder::class,
            GroupMembersTableSeeder::class,
            SheetsTableSeeder::class,
            SheetQuestionTableSeeder::class,
            ContestsTableSeeder::class,
            ContestProblemsTableSeeder::class,
            ContestTeamsTableSeeder::class,
            ContestTeamUserTableSeeder::class,
            ContestParticipantsTableSeeder::class,
            ContestSubmissionsTableSeeder::class,
        ]);
    }
}
