<?php

declare(strict_types=1);

use ILIAS\UI\Implementation\Component\Player\Video;

/**
 * @ilCtrl_IsCalledBy ilVideoDemoConfigGUI: ilObjComponentSettingsGUI
 */
class ilVideoDemoConfigGUI extends ilPluginConfigGUI
{
    private const SHOW_CONFIG = 'configure';
    private const SAVE_CONFIG = 'saveConfigForm';

    private \ILIAS\DI\Container $dic;
    private ilSetting $settings;

    public function __construct()
    {
        global $DIC;
        $this->dic = $DIC;
        $this->settings = new ilSetting('VideoDemo');
    }

    /**
     * @param $cmd
     * @return void
     */
    public function performCommand($cmd): void
    {
        $cmd = $this->dic->ctrl()->getCmd();

        switch ($cmd) {
            case self::SHOW_CONFIG:
            case self::SAVE_CONFIG:
                $this->$cmd();
                break;
        }
    }

    private function configure(): void
    {
        $this->dic->ui()->mainTemplate()->setContent(
            $this->dic->ui()->renderer()->render([
                $this->initConfigForm(),
            ])
            . $this->showVideo()
        );
    }

    private function initConfigForm(): \ILIAS\UI\Component\Input\Container\Form\Standard
    {
        $f = $this->dic->ui()->factory();
        $field = $f->input()->field();
        $irss = $this->dic->resourceStorage();

        $video_input = $field->file(new ilVideoDemoUploadHandlerGUI(), 'Video Upload');
        $rid = $this->settings->get('video', '');
        if ($irss->manage()->find($rid)) {
            $video_input = $video_input->withValue([$rid]);
        }

        $form = $f->input()->container()->form()->standard(
            $this->dic->ctrl()->getFormAction($this, self::SAVE_CONFIG),
            ['video' => $video_input]
        );

        return $form;
    }

    private function saveConfigForm(): void
    {
        $form = $this->initConfigForm();
        $form = $form->withRequest($this->dic->http()->request());
        $form_data = $form->getData();

        $rid = current($form_data['video']) ?: '';
        $this->settings->set('video', $rid);

        $this->dic->ui()->mainTemplate()->setOnScreenMessage(ilGlobalTemplateInterface::MESSAGE_TYPE_SUCCESS, $this->dic->language()->txt('saved_successfully'), true);
        $this->dic->ctrl()->redirect($this, self::SHOW_CONFIG);
    }

    private function showVideo(): string
    {
        $f = $this->dic->ui()->factory();
        $r = $this->dic->ui()->renderer();
        $irss = $this->dic->resourceStorage();

        if ($identification = $irss->manage()->find($this->settings->get('video', ''))) {
            $src = $irss->consume()->src($identification)->getSrc();

            return $r->render(
                $f->player()->video($src)
            );
        }

        return '';
    }
}