
$utf8NoBom = New-Object System.Text.UTF8Encoding $false
$cssDir = "c:\xampp\htdocs\SaveBites\public\assets\css\pages\restaurant"
$names  = @("addOffer","dashboard","offers","orders","profile")

$newBlock = @"

/* ── Restaurant navbar: plain profile icon (no circle) ── */
.restaurant-profile-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  padding: 6px;
  background: transparent;
  border: 0;
  border-radius: 0;
  color: var(--forest, #a64c1d);
  transition: color 160ms ease, transform 160ms ease;
}
.restaurant-profile-icon svg {
  width: 24px;
  height: 24px;
}
.restaurant-profile-icon:hover {
  transform: translateY(-1px);
  color: var(--sage, #e7833b);
}
.restaurant-profile-icon:focus-visible {
  outline: 3px solid var(--role-focus-ring, rgba(217, 116, 45, 0.22));
  outline-offset: 2px;
}
@media (max-width: 600px) {
  .restaurant-profile-icon svg { width: 21px; height: 21px; }
}
"@

foreach ($n in $names) {
    $p = "$cssDir\$n.css"
    $raw = [System.IO.File]::ReadAllText($p, [System.Text.Encoding]::UTF8)

    # Cut the existing .restaurant-profile-icon block (from its comment to the block end)
    $start = $raw.IndexOf("/* " + [char]0x2500 + [char]0x2500 + " Restaurant navbar")
    if ($start -lt 0) { $start = $raw.IndexOf(".restaurant-profile-icon") }
    if ($start -ge 0) {
        $cs = $raw.LastIndexOf("/*", $start); if ($cs -lt 0) { $cs = $start }
        # find end: the closing brace of the 600px media query following the block
        $mq = $raw.IndexOf("@media (max-width: 600px)", $cs)
        if ($mq -ge 0) {
            $close = $raw.IndexOf("}", $raw.IndexOf(".restaurant-profile-icon svg", $mq))
            if ($close -ge 0) {
                $raw = $raw.Substring(0, $cs).TrimEnd() + "`n" + $newBlock + "`n" + $raw.Substring($close + 1).TrimStart()
                Write-Output "$n.css replaced"
            } else { Write-Output "$n.css END NOT FOUND" }
        } else {
            # fallback: just cut to end (block was last)
            $raw = $raw.Substring(0, $cs).TrimEnd() + "`n" + $newBlock
            Write-Output "$n.css replaced (tail)"
        }
    } else {
        Write-Output "$n.css no block found"
    }

    [System.IO.File]::WriteAllText($p, $raw, $utf8NoBom)
}

Write-Output "=== verify ==="
foreach ($n in $names) {
    $c = [System.IO.File]::ReadAllText("$cssDir\$n.css", [System.Text.Encoding]::UTF8)
    $noBorder = $c -match 'restaurant-profile-icon\s*\{[^}]*border:\s*0'
    $noCircle = -not ($c.Contains("border-radius: 50%") -and $c.Contains("restaurant-profile-icon {"))
    $plain = $c.Contains("background: transparent")
    Write-Output "$n : border0=$noBorder transparent=$plain"
}
