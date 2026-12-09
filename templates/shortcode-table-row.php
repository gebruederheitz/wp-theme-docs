<?php
    /**
     * @var array{0: \Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\ShortcodeDocumentation} $args
     * @var \Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\ShortcodeDocumentation $doc
     */
    [$doc] = $args;

    $parameters = $doc->parameters;
    $parameterCount = count($parameters);
    $rowspanValue = $parameterCount ?: '1';
    $rowspan = "rowspan=\"$rowspanValue\"";
    $index = 0;
?>
<tr>
    <td <?= $rowspan ?>>
        <pre><code><?= esc_html($doc->shortcode) ?></code></pre>
    </td>
    <?php if ($doc->hasParameters()): ?>
    <?php foreach ($parameters as $parameterName => $parameterDescription): ?>
    <?php if ($index > 0): ?></tr><tr><?php endif; ?>
    <td><?= esc_html($parameterName) ?></td>
    <td><?= wp_kses_post($parameterDescription) ?></td>
    <?php if ($index === 0): ?>
        <td <?= $rowspan ?>>
            <p>
                <?= wp_kses_post($doc->description) ?>
            </p>
        </td>
        <td <?= $rowspan ?>>
            <ul>
                <?php foreach ($doc->examples as $example): ?>
                    <li><pre><code lang="html"><?= esc_html($example) ?></code></pre></li>
                <?php endforeach; ?>
            </ul>
        </td>
    <?php endif; ?>
    <?php ++$index; ?>
    <?php endforeach; ?>
    <?php else: ?>
        <td colspan="2">--</td>
    <?php endif; ?>

    <?php if (!$parameterCount): ?>
        <td <?= $rowspan ?>>
            <p>
                <?= wp_kses_post($doc->description) ?>
            </p>
        </td>
        <td <?= $rowspan ?>>
            <ul>
                <?php foreach ($doc->examples as $example): ?>
                    <li><pre><code lang="html"><?= esc_html($example) ?></code></pre></li>
                <?php endforeach; ?>
            </ul>
        </td>
    <?php endif; ?>
</tr>
