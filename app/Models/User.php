<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use App\Models\Course;
use App\Models\Submission;
use App\Models\QuizAttempt;
use App\Models\Point;
use App\Models\PointLog;
use App\Models\Badge;
use App\Models\MaterialProgress;
use App\Models\ForumPost;
use App\Models\ForumReply;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'nis',
        'email',
        'password',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function canAccessPanel(Panel $panel): bool
    {
        return in_array($this->role, ['admin', 'teacher'], true);
    }

    public function courses()
    {
        return $this->belongsToMany(Course::class, 'course_user');
    }

    public function submissions()
    {
        return $this->hasMany(Submission::class);
    }

    public function quizAttempts()
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function point()
    {
        return $this->hasOne(Point::class);
    }

    public function pointLogs()
    {
        return $this->hasMany(PointLog::class);
    }

    public function badges()
    {
        return $this->belongsToMany(Badge::class, 'user_badges')
            ->withPivot('earned_at');
    }

    public function enrolledCourses()
    {
        return $this->belongsToMany(Course::class, 'course_user');
    }

    public function materialProgress()
    {
        return $this->hasMany(MaterialProgress::class);
    }

    public function userAchievements()
    {
        return $this->hasMany(UserAchievement::class);
    }

    /**
     * Reward yang dimiliki user.
     */
    public function userRewards(): HasMany
    {
        return $this->hasMany(UserReward::class);
    }

    /**
     * Pengaturan tampilan profil user.
     */
    public function profileSettings(): HasOne
    {
        return $this->hasOne(UserProfileSetting::class);
    }

    /**
     * Reward yang dimiliki user melalui relasi many-to-many.
     */
    public function rewards(): BelongsToMany
    {
        return $this->belongsToMany(Reward::class, 'user_rewards')
            ->withPivot(['id', 'source_type', 'source_id', 'acquired_at'])
            ->withTimestamps();
    }

    /**
     * Catatan Collection Set yang telah diselesaikan.
     */
    public function collectionSetCompletions(): HasMany
    {
        return $this->hasMany(UserCollectionSet::class);
    }

    /**
     * Collection Sets yang telah diselesaikan.
     */
    public function completedCollectionSets(): BelongsToMany
    {
        return $this->belongsToMany(
            CollectionSet::class,
            'user_collection_sets'
        )
            ->withPivot(['id', 'completed_at'])
            ->withTimestamps();
    }

    public function forumPosts()
    {
        return $this->hasMany(ForumPost::class);
    }

    public function forumReplies()
    {
        return $this->hasMany(ForumReply::class);
    }
    }
