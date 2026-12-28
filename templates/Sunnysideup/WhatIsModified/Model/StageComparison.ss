<h2 class="what-is-modified__title"><%t Sunnysideup\WhatIsModified\Model\StageComparison.HEADING 'What is modified in “{title}”?' title=$Title %></h2>
<% if $Items %>
    <p class="what-is-modified__legend">
        <del><%t Sunnysideup\WhatIsModified\Model\StageComparison.ONLIVE 'Live now' %></del>
        <ins><%t Sunnysideup\WhatIsModified\Model\StageComparison.ONDRAFT 'In the draft' %></ins>
    </p>
    <% loop $Items %>
        <section class="what-is-modified__item">
            <% if not $IsMain %>
                <h3 class="what-is-modified__item-title">
                    $Title
                    <small>$Type</small>
                    <span class="what-is-modified__status what-is-modified__status--$Status">$StatusLabel</span>
                </h3>
            <% end_if %>
            <% if $Fields %>
                <dl class="what-is-modified__fields">
                    <% loop $Fields %>
                        <dt>$Title</dt>
                        <dd>$Diff</dd>
                    <% end_loop %>
                </dl>
            <% end_if %>
            <% if $HiddenFields %>
                <p class="what-is-modified__hidden"><%t Sunnysideup\WhatIsModified\Model\StageComparison.HIDDEN 'Also changed, but not in the edit form: {fields}' fields=$HiddenFields %></p>
            <% end_if %>
        </section>
    <% end_loop %>
<% else %>
    <p><%t Sunnysideup\WhatIsModified\Model\StageComparison.NONE 'The content is the same. The draft was saved again after it was last published, but no fields differ.' %></p>
<% end_if %>
