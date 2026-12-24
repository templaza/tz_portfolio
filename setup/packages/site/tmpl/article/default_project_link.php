<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    DuongTVTemPlaza

# Copyright: Copyright (C) 2011-2024 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://tzportfolio.com

# Technical Support:  Forum - https://github.com/templaza/tz_portfolio/issues/

# Family website: http://templaza.com

# Family Support: Forum - https://templaza.com/Forums.html

-------------------------------------------------------------------------*/

// no direct access
defined('_JEXEC') or die;

$projectLink    = (string) $this->item->params->get('project_link');

// Only allow safe link schemes (block javascript:, data:, etc.)
if ($projectLink !== '' && !preg_match('#^(https?:|mailto:|tel:|/|\#)#i', $projectLink)) {
    $projectLink = '';
}

$projectLinkTitle   = (string) $this->item->params->get('project_link_title');

if ($projectLink !== '') :
    ?>
    <div class="tpPortfolioLink"><a href="<?php echo htmlspecialchars($projectLink, ENT_QUOTES, 'UTF-8'); ?>" title="<?php
        echo htmlspecialchars($projectLinkTitle, ENT_QUOTES, 'UTF-8');
        ?>" target="_blank" rel="noopener noreferrer" itemprop="url" class="btn btn-default btn-secondary btn-block btn-large btn-lg"><?php
            echo htmlspecialchars($projectLinkTitle, ENT_QUOTES, 'UTF-8'); ?></a></div>
<?php endif; ?>