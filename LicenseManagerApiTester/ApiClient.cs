using System.Net.Http;
using System.Text;

namespace LicenseManagerApiTester;

/// <summary>
/// Cliente HTTP para testar a API do License Manager.
/// </summary>
public static class ApiClient
{
    private static readonly HttpClient HttpClient = new()
    {
        Timeout = TimeSpan.FromSeconds(30)
    };

    /// <summary>GET para health check.</summary>
    public static async Task<(int StatusCode, string Body)> GetAsync(string baseUrl, string endpoint, CancellationToken ct = default)
    {
        var url = Combine(baseUrl, endpoint);
        using var response = await HttpClient.GetAsync(url, ct).ConfigureAwait(false);
        var body = await response.Content.ReadAsStringAsync(ct).ConfigureAwait(false);
        return ((int)response.StatusCode, body);
    }

    /// <summary>POST com form url-encoded (license_key, hardware_id, etc.).</summary>
    public static async Task<(int StatusCode, string Body)> PostFormAsync(string baseUrl, string endpoint, IEnumerable<KeyValuePair<string, string>> formData, CancellationToken ct = default)
    {
        var url = Combine(baseUrl, endpoint);
        var content = new FormUrlEncodedContent(formData);
        using var response = await HttpClient.PostAsync(url, content, ct).ConfigureAwait(false);
        var body = await response.Content.ReadAsStringAsync(ct).ConfigureAwait(false);
        return ((int)response.StatusCode, body);
    }

    private static string Combine(string baseUrl, string path)
    {
        baseUrl = baseUrl?.TrimEnd('/') ?? "";
        if (path.StartsWith("/")) path = path.TrimStart('/');
        return string.IsNullOrEmpty(baseUrl) ? path : $"{baseUrl}/{path}";
    }
}
