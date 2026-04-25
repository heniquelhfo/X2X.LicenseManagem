using System;
using System.Collections.Generic;
using System.Drawing;
using System.Net.Http;
using System.Text.Json;
using System.Text.Encodings.Web;
using System.Threading.Tasks;
using System.Windows.Forms;

namespace POC_LicenseClient
{
    public partial class Form1 : Form
    {
        // 🚨 Sugestão: Use uma única instância configurada do HttpClient para evitar Socket Exhaustion.
        // Adicione um Timeout e Headers, se necessário.
        private static readonly HttpClient client = new HttpClient
        {
            Timeout = TimeSpan.FromSeconds(15) // Tempo limite de 15 segundos
        };

        public Form1()
        {
            InitializeComponent();
        }

        private void Form1_Load(object sender, EventArgs e)
        {
            // Gera e preenche um Hardware ID robusto ao carregar o formulário
            // 🚨 Sugestão: Usa a lógica combinada da classe HardwareInfo
            txtApiUrl.Text = "http://localhost:8080/site/LicenseManager/api/"; // Valor padrão
            txtHardwareId.Text = HardwareInfo.GetHardwareId();
            statusLabel.Text = "Pronto";
        }

        // Removido o método GetHardwareId() daqui, agora está em HardwareInfo.cs

        private async void btnValidate_Click(object sender, EventArgs e)
        {
            await ExecuteApiRequest("validate_license.php");
        }

        private async void btnDeactivate_Click(object sender, EventArgs e)
        {
            await ExecuteApiRequest("deactivate_license.php");
        }

        private async void btnHeartbeat_Click(object sender, EventArgs e)
        {
            await ExecuteApiRequest("heartbeat.php");
        }

        /// <summary>
        /// Método central para executar as chamadas à API usando o HttpClient configurado.
        /// </summary>
        private async Task ExecuteApiRequest(string endpoint)
        {
            // ... (Validação de entrada permanece igual)
            if (string.IsNullOrWhiteSpace(txtApiUrl.Text) || string.IsNullOrWhiteSpace(txtLicenseKey.Text) || string.IsNullOrWhiteSpace(txtHardwareId.Text))
            {
                MessageBox.Show("A Chave de Licença e o Hardware ID são obrigatórios.", "Entrada Inválida", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                return;
            }

            statusLabel.Text = $"Enviando requisição para {endpoint}...";
            txtResponse.Clear();
            ToggleButtons(false);

            try
            {
                var values = new Dictionary<string, string>
                {
                    { "license_key", txtLicenseKey.Text },
                    { "hardware_id", txtHardwareId.Text }
                };

                var content = new FormUrlEncodedContent(values);

                // Constrói a URL completa a partir do TextBox
                var requestUri = new Uri(new Uri(txtApiUrl.Text), endpoint);
                var response = await client.PostAsync(requestUri, content); 

                var responseString = await response.Content.ReadAsStringAsync();

                // Tenta formatar o JSON e exibir com tema dark e cores (JSON/HTML-like)
                try
                {
                    string jsonFormatted;
                    using (var jDoc = JsonDocument.Parse(responseString))
                    {
                        jsonFormatted = JsonSerializer.Serialize(jDoc, new JsonSerializerOptions
                        {
                            WriteIndented = true,
                            Encoder = JavaScriptEncoder.UnsafeRelaxedJsonEscaping
                        });
                    }
                    ApplyJsonColoring(txtResponse, jsonFormatted);
                }
                catch
                {
                    txtResponse.Clear();
                    txtResponse.Text = responseString;
                }

                if (response.IsSuccessStatusCode)
                {
                    statusLabel.Text = "Sucesso!";
                }
                else
                {
                    // Trata códigos de erro HTTP como 400, 404, 500
                    statusLabel.Text = $"Erro: HTTP {(int)response.StatusCode}";
                }
            }
            catch (HttpRequestException ex)
            {
                // Captura falhas de DNS, Conexão Recusada ou Timeout
                statusLabel.Text = "Erro de Conexão ou Timeout!";
                txtResponse.Clear();
                txtResponse.AppendText($"Não foi possível conectar à API ou a requisição expirou.\n\nDetalhes: {ex.Message}");
            }
            catch (TaskCanceledException) when (!client.Timeout.Equals(System.Threading.Timeout.InfiniteTimeSpan))
            {
                // Captura especificamente o Timeout do HttpClient
                statusLabel.Text = "Timeout de Requisição!";
                txtResponse.Clear();
                txtResponse.AppendText("A requisição demorou muito e foi cancelada pelo cliente (Timeout de 15s).");
            }
            catch (Exception ex)
            {
                statusLabel.Text = "Erro Inesperado!";
                txtResponse.Clear();
                txtResponse.AppendText($"Ocorreu um erro inesperado.\n\nDetalhes: {ex.Message}");
            }
            finally
            {
                ToggleButtons(true);
            }
        }

        /// <summary>
        /// Habilita ou desabilita os botões durante uma requisição.
        /// </summary>
        private void ToggleButtons(bool enabled)
        {
            btnValidate.Enabled = enabled;
            btnDeactivate.Enabled = enabled;
            btnHeartbeat.Enabled = enabled;
        }

        /// <summary>
        /// Aplica tema escuro e coloração tipo JSON/editor ao RichTextBox (chaves, strings, números, literais).
        /// </summary>
        private static void ApplyJsonColoring(RichTextBox rtb, string json)
        {
            rtb.Clear();
            if (string.IsNullOrEmpty(json)) return;

            // Cores no estilo tema escuro (similar a editores de código)
            Color punctuation = Color.FromArgb(128, 128, 128);   // { } [ ] , :
            Color key = Color.FromArgb(156, 220, 254);           // nomes de propriedade
            Color stringValue = Color.FromArgb(206, 145, 120);   // strings
            Color number = Color.FromArgb(181, 206, 168);        // números
            Color literal = Color.FromArgb(86, 156, 214);       // true, false, null
            Color defaultText = Color.FromArgb(220, 220, 220);   // texto base

            int i = 0;
            int len = json.Length;

            while (i < len)
            {
                char c = json[i];

                // Espaços e quebras de linha
                if (char.IsWhiteSpace(c))
                {
                    int start = i;
                    while (i < len && char.IsWhiteSpace(json[i])) i++;
                    AppendColored(rtb, json.Substring(start, i - start), defaultText);
                    continue;
                }

                // Pontuação
                if (c == '{' || c == '}' || c == '[' || c == ']' || c == ',' || c == ':')
                {
                    AppendColored(rtb, c.ToString(), punctuation);
                    i++;
                    continue;
                }

                // String entre aspas duplas (pode ser chave ou valor; após ':' é valor)
                if (c == '"')
                {
                    int start = i;
                    i++;
                    while (i < len && json[i] != '"')
                    {
                        if (json[i] == '\\') i++;
                        i++;
                    }
                    if (i < len) i++;
                    string segment = json.Substring(start, i - start);
                    // Heurística: se o próximo caractere não-branco é ':', é chave
                    int next = i;
                    while (next < len && char.IsWhiteSpace(json[next])) next++;
                    bool isKey = next < len && json[next] == ':';
                    AppendColored(rtb, segment, isKey ? key : stringValue);
                    continue;
                }

                // Número
                if (char.IsDigit(c) || (c == '-' && i + 1 < len && char.IsDigit(json[i + 1])))
                {
                    int start = i;
                    if (json[i] == '-') i++;
                    while (i < len && (char.IsDigit(json[i]) || json[i] == '.' || json[i] == 'e' || json[i] == 'E' || json[i] == '+' || json[i] == '-')) i++;
                    AppendColored(rtb, json.Substring(start, i - start), number);
                    continue;
                }

                // true, false, null
                if (i + 4 <= len && json.Substring(i, 4) == "true")
                {
                    AppendColored(rtb, "true", literal);
                    i += 4;
                    continue;
                }
                if (i + 5 <= len && json.Substring(i, 5) == "false")
                {
                    AppendColored(rtb, "false", literal);
                    i += 5;
                    continue;
                }
                if (i + 4 <= len && json.Substring(i, 4) == "null")
                {
                    AppendColored(rtb, "null", literal);
                    i += 4;
                    continue;
                }

                AppendColored(rtb, c.ToString(), defaultText);
                i++;
            }

            rtb.SelectionStart = 0;
            rtb.ScrollToCaret();
        }

        private static void AppendColored(RichTextBox rtb, string text, Color color)
        {
            rtb.SelectionStart = rtb.TextLength;
            rtb.SelectionLength = 0;
            rtb.SelectionColor = color;
            rtb.AppendText(text);
            rtb.SelectionColor = rtb.ForeColor;
        }
    }
}