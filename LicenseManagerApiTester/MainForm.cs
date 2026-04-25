using System.Text.Encodings.Web;
using System.Text.Json;
using System.Text.RegularExpressions;

namespace LicenseManagerApiTester;

public partial class MainForm : Form
{
    private TextBox _txtBaseUrl = null!;
    private TabControl _tabControl = null!;
    private RichTextBox _txtResponse = null!;
    private Label _lblStatus = null!;

    private static readonly Color DarkBack = Color.FromArgb(30, 30, 30);
    private static readonly Color DarkDefault = Color.FromArgb(212, 212, 212);
    private static readonly Color JsonKey = Color.FromArgb(156, 220, 254);
    private static readonly Color JsonString = Color.FromArgb(206, 145, 120);
    private static readonly Color JsonNumber = Color.FromArgb(181, 206, 168);
    private static readonly Color JsonKeyword = Color.FromArgb(86, 156, 214);
    private static readonly Color JsonPunctuation = Color.FromArgb(212, 212, 212);
    private static readonly Color HttpHeader = Color.FromArgb(78, 201, 176);

    public MainForm()
    {
        InitializeComponent();
        BuildUi();
    }

    private void BuildUi()
    {
        Text = "License Manager - Testador da API";
        Size = new Size(720, 640);
        StartPosition = FormStartPosition.CenterScreen;
        MinimumSize = new Size(620, 520);

        // Ordem de adição: primeiro os que ficam nas bordas, por último o que preenche (Fill)
        _lblStatus = new Label
        {
            Dock = DockStyle.Bottom,
            Height = 28,
            Text = "Pronto.",
            Padding = new Padding(8, 4, 0, 0),
            AutoSize = false
        };
        Controls.Add(_lblStatus);

        _txtResponse = new RichTextBox
        {
            Dock = DockStyle.Fill,
            Multiline = true,
            ScrollBars = RichTextBoxScrollBars.Both,
            WordWrap = false,
            ReadOnly = true,
            Font = new Font("Consolas", 9.5f),
            BackColor = DarkBack,
            ForeColor = DarkDefault,
            BorderStyle = BorderStyle.FixedSingle,
            MinimumSize = new Size(200, 120)
        };
        Controls.Add(_txtResponse);

        // Painel das abas com altura fixa para os botões sempre aparecerem
        var pnlTabs = new Panel
        {
            Dock = DockStyle.Top,
            Height = 260,
            MinimumSize = new Size(400, 220),
            Padding = new Padding(0),
            BorderStyle = BorderStyle.FixedSingle
        };
        _tabControl = new TabControl
        {
            Dock = DockStyle.Fill,
            Padding = new Point(4, 4)
        };
        _tabControl.Controls.Add(CreateTabSistema());
        _tabControl.Controls.Add(CreateTabValidate());
        _tabControl.Controls.Add(CreateTabDeactivate());
        _tabControl.Controls.Add(CreateTabHeartbeat());
        _tabControl.Controls.Add(CreateTabReportUsage());
        pnlTabs.Controls.Add(_tabControl);
        Controls.Add(pnlTabs);

        // URL no topo
        var pnlTop = new Panel { Dock = DockStyle.Top, Height = 56, Padding = new Padding(8) };
        var lblUrl = new Label { Text = "URL base da API:", AutoSize = true, Location = new Point(8, 18) };
        _txtBaseUrl = new TextBox
        {
            Location = new Point(130, 14),
            Text = "http://localhost/site/LicenseManager/api"
        };
        pnlTop.Controls.Add(lblUrl);
        pnlTop.Controls.Add(_txtBaseUrl);
        pnlTop.Resize += (_, _) => { _txtBaseUrl.Width = Math.Max(200, pnlTop.ClientSize.Width - _txtBaseUrl.Left - 12); };
        _txtBaseUrl.Width = 420;
        Controls.Add(pnlTop);
    }

    /// <summary>Gera um hardware_id para esta máquina no formato HostName_Hash (hash de CPU + placa-mãe + disco).</summary>
    private static string GetDefaultHardwareId() => HardwareId.GetHardwareId();

    private TabPage CreateTabSistema()
    {
        var page = new TabPage("Sistema - Health");
        var btn = new Button { Text = "GET Health", Location = new Point(12, 12), Width = 120 };
        btn.Click += async (_, _) => await RunHealthAsync();
        page.Controls.Add(btn);
        return page;
    }

    private TabPage CreateTabValidate()
    {
        var page = new TabPage("Validar Licença");
        var lblKey = new Label { Text = "license_key:", Location = new Point(12, 16), AutoSize = true };
        var txtKey = new TextBox { Location = new Point(12, 34), Width = 320 };
        var lblHw = new Label { Text = "hardware_id:", Location = new Point(12, 64), AutoSize = true };
        var txtHw = new TextBox { Location = new Point(12, 82), Width = 320, Text = GetDefaultHardwareId() };
        var btn = new Button { Text = "POST Validar", Location = new Point(12, 120), Width = 120 };
        btn.Click += async (_, _) => await RunValidateAsync(txtKey.Text, txtHw.Text);
        page.Controls.AddRange(new Control[] { lblKey, txtKey, lblHw, txtHw, btn });
        return page;
    }

    private TabPage CreateTabDeactivate()
    {
        var page = new TabPage("Desativar Licença");
        var lblKey = new Label { Text = "license_key:", Location = new Point(12, 16), AutoSize = true };
        var txtKey = new TextBox { Location = new Point(12, 34), Width = 320 };
        var lblHw = new Label { Text = "hardware_id:", Location = new Point(12, 64), AutoSize = true };
        var txtHw = new TextBox { Location = new Point(12, 82), Width = 320, Text = GetDefaultHardwareId() };
        var btn = new Button { Text = "POST Desativar", Location = new Point(12, 120), Width = 120 };
        btn.Click += async (_, _) => await RunDeactivateAsync(txtKey.Text, txtHw.Text);
        page.Controls.AddRange(new Control[] { lblKey, txtKey, lblHw, txtHw, btn });
        return page;
    }

    private TabPage CreateTabHeartbeat()
    {
        var page = new TabPage("Heartbeat");
        var lblKey = new Label { Text = "license_key:", Location = new Point(12, 16), AutoSize = true };
        var txtKey = new TextBox { Location = new Point(12, 34), Width = 320 };
        var lblHw = new Label { Text = "hardware_id:", Location = new Point(12, 64), AutoSize = true };
        var txtHw = new TextBox { Location = new Point(12, 82), Width = 320, Text = GetDefaultHardwareId() };
        var btn = new Button { Text = "POST Heartbeat", Location = new Point(12, 120), Width = 120 };
        btn.Click += async (_, _) => await RunHeartbeatAsync(txtKey.Text, txtHw.Text);
        page.Controls.AddRange(new Control[] { lblKey, txtKey, lblHw, txtHw, btn });
        return page;
    }

    private TabPage CreateTabReportUsage()
    {
        var page = new TabPage("Report Usage");
        var lblKey = new Label { Text = "license_key:", Location = new Point(12, 16), AutoSize = true };
        var txtKey = new TextBox { Location = new Point(12, 34), Width = 320 };
        var lblHw = new Label { Text = "hardware_id:", Location = new Point(12, 64), AutoSize = true };
        var txtHw = new TextBox { Location = new Point(12, 82), Width = 320, Text = GetDefaultHardwareId() };
        var lblNum = new Label { Text = "numero_usuarios_ativos (opcional):", Location = new Point(12, 112), AutoSize = true };
        var txtNum = new TextBox { Location = new Point(12, 130), Width = 120 };
        var lblProc = new Label { Text = "processos_incremento (opcional):", Location = new Point(12, 160), AutoSize = true };
        var txtProc = new TextBox { Location = new Point(12, 178), Width = 120 };
        var btn = new Button { Text = "POST Report Usage", Location = new Point(12, 210), Width = 140 };
        btn.Click += async (_, _) => await RunReportUsageAsync(txtKey.Text, txtHw.Text, txtNum.Text, txtProc.Text);
        page.Controls.AddRange(new Control[] { lblKey, txtKey, lblHw, txtHw, lblNum, txtNum, lblProc, txtProc, btn });
        return page;
    }

    private string BaseUrl => _txtBaseUrl.Text.Trim();

    private void SetResponse(int statusCode, string body)
    {
        string fullText;
        try
        {
            var opts = new JsonSerializerOptions
            {
                WriteIndented = true,
                Encoder = JavaScriptEncoder.UnsafeRelaxedJsonEscaping
            };
            var formatted = JsonSerializer.Serialize(JsonSerializer.Deserialize<JsonElement>(body), opts);
            fullText = $"[HTTP {statusCode}]\r\n\r\n{formatted}";
        }
        catch
        {
            fullText = $"[HTTP {statusCode}]\r\n\r\n{body}";
        }
        ApplyDarkJsonResponse(fullText);
        _lblStatus.Text = $"HTTP {statusCode}";
    }

    private void SetError(string message)
    {
        _txtResponse.Text = message;
        _txtResponse.BackColor = DarkBack;
        _txtResponse.ForeColor = DarkDefault;
        _txtResponse.SelectAll();
        _txtResponse.SelectionColor = DarkDefault;
        _lblStatus.Text = "Erro";
    }

    private void ApplyDarkJsonResponse(string fullText)
    {
        _txtResponse.Clear();
        _txtResponse.BackColor = DarkBack;
        _txtResponse.ForeColor = DarkDefault;
        _txtResponse.Text = fullText;
        _txtResponse.Select(0, fullText.Length);
        _txtResponse.SelectionColor = DarkDefault;

        void ColorRange(int start, int length, Color c)
        {
            if (length <= 0 || start < 0 || start + length > fullText.Length) return;
            _txtResponse.Select(start, length);
            _txtResponse.SelectionColor = c;
        }

        // [HTTP 200]
        var httpMatch = Regex.Match(fullText, @"\[HTTP \d+\]");
        if (httpMatch.Success) ColorRange(httpMatch.Index, httpMatch.Length, HttpHeader);

        // JSON keys: "key":
        foreach (Match m in Regex.Matches(fullText, @"""(?:[^""\\]|\\.)*""\s*:"))
            ColorRange(m.Index, m.Length, JsonKey);

        // String values (quoted string not followed by :)
        foreach (Match m in Regex.Matches(fullText, @"""(?:[^""\\]|\\.)*"""))
        {
            int pos = m.Index + m.Length;
            while (pos < fullText.Length && char.IsWhiteSpace(fullText[pos])) pos++;
            if (pos >= fullText.Length || fullText[pos] != ':')
                ColorRange(m.Index, m.Length, JsonString);
        }

        // Numbers
        foreach (Match m in Regex.Matches(fullText, @"-?\d+\.?\d*([eE][+-]?\d+)?"))
            ColorRange(m.Index, m.Length, JsonNumber);

        // null, true, false
        foreach (Match m in Regex.Matches(fullText, @"\b(null|true|false)\b"))
            ColorRange(m.Index, m.Length, JsonKeyword);

        _txtResponse.Select(0, 0);
    }

    private async Task RunHealthAsync()
    {
        if (string.IsNullOrWhiteSpace(BaseUrl)) { SetError("Informe a URL base da API."); return; }
        _lblStatus.Text = "Enviando GET health.php...";
        try
        {
            var (code, body) = await ApiClient.GetAsync(BaseUrl, "health.php");
            SetResponse(code, body);
        }
        catch (Exception ex)
        {
            SetError($"Erro: {ex.Message}");
        }
    }

    private async Task RunValidateAsync(string licenseKey, string hardwareId)
    {
        if (string.IsNullOrWhiteSpace(BaseUrl)) { SetError("Informe a URL base da API."); return; }
        var form = new List<KeyValuePair<string, string>>
        {
            new("license_key", licenseKey ?? ""),
            new("hardware_id", hardwareId ?? "")
        };
        _lblStatus.Text = "Enviando POST validate_license.php...";
        try
        {
            var (code, body) = await ApiClient.PostFormAsync(BaseUrl, "validate_license.php", form);
            SetResponse(code, body);
        }
        catch (Exception ex)
        {
            SetError($"Erro: {ex.Message}");
        }
    }

    private async Task RunDeactivateAsync(string licenseKey, string hardwareId)
    {
        if (string.IsNullOrWhiteSpace(BaseUrl)) { SetError("Informe a URL base da API."); return; }
        var form = new List<KeyValuePair<string, string>>
        {
            new("license_key", licenseKey ?? ""),
            new("hardware_id", hardwareId ?? "")
        };
        _lblStatus.Text = "Enviando POST deactivate_license.php...";
        try
        {
            var (code, body) = await ApiClient.PostFormAsync(BaseUrl, "deactivate_license.php", form);
            SetResponse(code, body);
        }
        catch (Exception ex)
        {
            SetError($"Erro: {ex.Message}");
        }
    }

    private async Task RunHeartbeatAsync(string licenseKey, string hardwareId)
    {
        if (string.IsNullOrWhiteSpace(BaseUrl)) { SetError("Informe a URL base da API."); return; }
        var form = new List<KeyValuePair<string, string>>
        {
            new("license_key", licenseKey ?? ""),
            new("hardware_id", hardwareId ?? "")
        };
        _lblStatus.Text = "Enviando POST heartbeat.php...";
        try
        {
            var (code, body) = await ApiClient.PostFormAsync(BaseUrl, "heartbeat.php", form);
            SetResponse(code, body);
        }
        catch (Exception ex)
        {
            SetError($"Erro: {ex.Message}");
        }
    }

    private async Task RunReportUsageAsync(string licenseKey, string hardwareId, string numeroUsuarios, string processosIncremento)
    {
        if (string.IsNullOrWhiteSpace(BaseUrl)) { SetError("Informe a URL base da API."); return; }
        var form = new List<KeyValuePair<string, string>>
        {
            new("license_key", licenseKey ?? ""),
            new("hardware_id", hardwareId ?? "")
        };
        if (int.TryParse(numeroUsuarios, out var num)) form.Add(new KeyValuePair<string, string>("numero_usuarios_ativos", num.ToString()));
        if (int.TryParse(processosIncremento, out var proc)) form.Add(new KeyValuePair<string, string>("processos_incremento", proc.ToString()));
        _lblStatus.Text = "Enviando POST report_usage.php...";
        try
        {
            var (code, body) = await ApiClient.PostFormAsync(BaseUrl, "report_usage.php", form);
            SetResponse(code, body);
        }
        catch (Exception ex)
        {
            SetError($"Erro: {ex.Message}");
        }
    }
}
