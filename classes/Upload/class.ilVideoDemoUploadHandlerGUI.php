<?php

declare(strict_types=1);

use ILIAS\FileUpload\DTO\UploadResult;
use ILIAS\FileUpload\Exception\IllegalStateException;
use ILIAS\FileUpload\Handler\AbstractCtrlAwareUploadHandler;
use ILIAS\FileUpload\Handler\BasicFileInfoResult;
use ILIAS\FileUpload\Handler\BasicHandlerResult;
use ILIAS\FileUpload\Handler\FileInfoResult;
use ILIAS\FileUpload\Handler\HandlerResult;
use ILIAS\ResourceStorage\Services;
use ILIAS\ResourceStorage\Stakeholder\ResourceStakeholder;

/**
 * @ilCtrl_isCalledBy ilVideoDemoUploadHandlerGUI: ilUIPluginRouterGUI
 */
class ilVideoDemoUploadHandlerGUI extends AbstractCtrlAwareUploadHandler
{
    private Services $storage;
    private ResourceStakeholder $stakeholder;

    public function __construct()
    {
        parent::__construct();
        global $DIC;
        $this->storage = $DIC->resourceStorage();
        $this->stakeholder = new ilVideoDemoStakeholder();
    }

    public function getUploadURL(): string
    {
        return $this->ctrl->getLinkTargetByClass([ilUIPluginRouterGUI::class, self::class], self::CMD_UPLOAD);
    }

    public function getFileRemovalURL(): string
    {
        return $this->ctrl->getLinkTargetByClass([ilUIPluginRouterGUI::class, self::class], self::CMD_REMOVE);
    }

    protected function getUploadResult(): HandlerResult
    {
        $this->upload->process();
        /** @var UploadResult $array */
        $array = $this->upload->getResults();
        $result = end($array);

        if ($result instanceof UploadResult && $result->isOK()) {
            $identifier = $this->storage->manage()
                                        ->upload($result, $this->stakeholder)
                                        ->serialize();
            $status = HandlerResult::STATUS_OK;
            $message = $result->getStatus()->getMessage();
        } else {
            $identifier = '';
            $status = HandlerResult::STATUS_FAILED;
            $message = $result->getStatus()->getMessage();
        }

        return new BasicHandlerResult(
            $this->getFileIdentifierParameterName(),
            $status,
            $identifier,
            $message,
        );
    }

    protected function getRemoveResult(string $identifier): HandlerResult
    {
        if ($id = $this->storage->manage()->find($identifier)) {
            $this->storage->manage()->remove($id, $this->stakeholder);
            $status = HandlerResult::STATUS_OK;
            $message = 'File deleted';
        } else {
            $status = HandlerResult::STATUS_FAILED;
            $message = 'File not found';
        }

        return new BasicHandlerResult(
            $this->getFileIdentifierParameterName(),
            $status,
            $identifier,
            $message
        );
    }

    public function getInfoResult(string $identifier): FileInfoResult
    {
        $id = $this->storage->manage()->find($identifier);

        if ($id === null) {
            return new BasicFileInfoResult($this->getFileIdentifierParameterName(), 'unknown', 'unknown', 0, 'unknown');
        }

        $result = $this->storage->manage()->getCurrentRevision($id)->getInformation();

        return new BasicFileInfoResult(
            $this->getFileIdentifierParameterName(),
            $identifier,
            $result->getTitle(),
            $result->getSize(),
            $result->getMimeType()
        );
    }

    public function getInfoForExistingFiles(array $file_ids): array
    {
        $infos = [];
        foreach ($file_ids as $file_id) {

            $id = $this->storage->manage()->find($file_id);

            if ($id === null) {
                continue;
            }

            $result = $this->storage->manage()->getCurrentRevision($id)->getInformation();

            $infos[] = new BasicFileInfoResult(
                $this->getFileIdentifierParameterName(),
                $file_id,
                $result->getTitle(),
                $result->getSize(),
                $result->getMimeType()
            );
        }

        return $infos;
    }
}