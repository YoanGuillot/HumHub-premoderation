<?php

namespace humhub\modules\premoderation\services;

use humhub\modules\content\components\ContentContainerPermissionManager;
use humhub\modules\content\models\Content;
use humhub\modules\content\permissions\ManageContent;
use humhub\modules\premoderation\models\Pending;
use humhub\modules\premoderation\Module;
use humhub\modules\premoderation\notifications\Approved;
use humhub\modules\premoderation\notifications\NewPending;
use humhub\modules\premoderation\notifications\Rejected;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use Yii;
use yii\web\Application as WebApplication;

class ModerationService
{
    /**
     * Contenus (par id d'objet PHP) à enregistrer dans la file d'attente après leur sauvegarde.
     *
     * @var array<int, bool>
     */
    private static array $submitted = [];

    /**
     * Un modérateur peut publier directement et valider les publications des autres :
     * droit "Gérer le contenu" de l'espace (propriétaire, administrateurs, modérateurs)
     * ou droit global "Gérer tout le contenu".
     */
    public static function isModerator(Space $space, ?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->isSystemAdmin() || $user->canManageAllContent()) {
            return true;
        }

        // Gestionnaire neuf : ne dépend pas d'un cache lié à un autre utilisateur
        return (new ContentContainerPermissionManager(['contentContainer' => $space, 'subject' => $user]))
            ->can(ManageContent::class);
    }

    /**
     * Ce contenu, enregistré maintenant par l'utilisateur connecté, doit-il être validé ?
     */
    public static function requiresModeration(Content $content): bool
    {
        if (!Yii::$app instanceof WebApplication || Yii::$app->user->isGuest) {
            // Console, cron (publication programmée), API sans utilisateur : pas de pré-modération
            return false;
        }

        $container = $content->container;
        if (!$container instanceof Space) {
            return false;
        }

        /** @var Module $module */
        $module = Yii::$app->getModule('premoderation');
        if (!in_array($content->object_model, $module->moderatedModels, true) || $module->isSpaceExempt($container)) {
            return false;
        }

        return !self::isModerator($container, Yii::$app->user->getIdentity());
    }

    /**
     * Avant enregistrement : un contenu qui allait être publié par un non-modérateur
     * est basculé en brouillon (visible seulement de l'auteur et des modérateurs).
     */
    public static function interceptPublication(Content $content): void
    {
        $state = (int)($content->state ?? Content::STATE_PUBLISHED);
        if ($state !== Content::STATE_PUBLISHED) {
            return;
        }

        if (!$content->isNewRecord
            && (!$content->isAttributeChanged('state') || (int)$content->getOldAttribute('state') === Content::STATE_PUBLISHED)) {
            // Modification d'un contenu déjà publié : non concernée
            return;
        }

        if (!self::requiresModeration($content)) {
            return;
        }

        $content->state = Content::STATE_DRAFT;
        self::$submitted[spl_object_id($content)] = true;
    }

    /**
     * Après enregistrement : crée (ou remet à zéro) l'entrée de la file et prévient les modérateurs.
     */
    public static function registerSubmission(Content $content): void
    {
        $key = spl_object_id($content);
        if (empty(self::$submitted[$key])) {
            return;
        }
        unset(self::$submitted[$key]);

        $pending = Pending::findOne(['content_id' => $content->id]) ?? new Pending(['content_id' => $content->id]);
        // Déjà en attente (ex. l'auteur reclique sur "Publier") : on ne re-notifie pas les modérateurs
        $alreadyPending = !$pending->isNewRecord && (int)$pending->status === Pending::STATUS_PENDING;
        $pending->status = Pending::STATUS_PENDING;
        $pending->reason = null;
        $pending->decided_at = null;
        $pending->decided_by = null;
        $pending->submitted_at = date('Y-m-d H:i:s');
        $pending->save();

        $space = $content->container;
        $model = $content->getModel();
        $author = $content->createdBy;
        if ($alreadyPending || !$space instanceof Space || $model === null) {
            return;
        }

        foreach (self::getNotifiedModerators($space) as $moderator) {
            if ($moderator->id === $content->created_by) {
                continue;
            }
            // Rattachée à l'espace (et non à la publication encore invisible) : HumHub écarte les notifications
            // dont le destinataire ne peut pas voir le contenu source, ce qui dépend du contexte d'exécution.
            NewPending::instance()->from($author)->about($space)->send($moderator);
        }
    }

    /**
     * Le contenu vient d'être publié : on clôt l'entrée de la file et on prévient l'auteur.
     */
    public static function markApproved(Content $content): void
    {
        $pending = Pending::findOne(['content_id' => $content->id, 'status' => Pending::STATUS_PENDING]);
        if ($pending === null) {
            return;
        }

        $user = Yii::$app instanceof WebApplication ? Yii::$app->user->getIdentity() : null;
        $pending->status = Pending::STATUS_APPROVED;
        $pending->decided_at = date('Y-m-d H:i:s');
        $pending->decided_by = $user?->id;
        $pending->save();

        $author = $content->createdBy;
        $model = $content->getModel();
        if ($model !== null && $author !== null && $user !== null && $author->id !== $user->id) {
            Approved::instance()->from($user)->about($model)->send($author);
        }
    }

    public static function reject(Pending $pending, User $moderator, ?string $reason): bool
    {
        $pending->status = Pending::STATUS_REJECTED;
        $pending->reason = $reason !== null && trim($reason) !== '' ? trim($reason) : null;
        $pending->decided_at = date('Y-m-d H:i:s');
        $pending->decided_by = $moderator->id;

        if (!$pending->save()) {
            return false;
        }

        $content = $pending->content;
        $model = $content?->getModel();
        $author = $content?->createdBy;
        if ($model !== null && $author !== null && $author->id !== $moderator->id) {
            Rejected::instance()->from($moderator)->about($model)->send($author);
        }

        return true;
    }

    /**
     * Destinataires des notifications "à valider" : les membres au rôle « Modérateur » de l'espace.
     * Les administrateurs système et les administrateurs/propriétaires de l'espace n'en reçoivent pas.
     * S'il n'y a aucun modérateur dans l'espace, on prévient à défaut les administrateurs et le propriétaire
     * de l'espace, pour qu'aucune demande ne reste ignorée.
     *
     * @return User[]
     */
    public static function getNotifiedModerators(Space $space): array
    {
        $moderators = $space->getMembershipUser()
            ->andWhere(['space_membership.group_id' => Space::USERGROUP_MODERATOR])
            ->all();

        if ($moderators !== []) {
            return $moderators;
        }

        return $space->getMembershipUser()
            ->andWhere(['space_membership.group_id' => [Space::USERGROUP_ADMIN, Space::USERGROUP_OWNER]])
            ->all();
    }

    /**
     * @return User[]
     */
    public static function getModerators(Space $space): array
    {
        $moderators = [];
        foreach ($space->getMembershipUser()->all() as $user) {
            if (self::isModerator($space, $user)) {
                $moderators[] = $user;
            }
        }

        return $moderators;
    }

    /**
     * Publications en attente dans un espace.
     */
    public static function findPendingQuery(Space $space)
    {
        return Pending::find()
            ->innerJoinWith('content')
            ->where([
                'premoderation_pending.status' => Pending::STATUS_PENDING,
                'content.contentcontainer_id' => $space->contentcontainer_id,
                'content.state' => Content::STATE_DRAFT,
            ])
            ->orderBy(['premoderation_pending.submitted_at' => SORT_ASC]);
    }
}
