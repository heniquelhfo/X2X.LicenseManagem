using System.Management;
using System.Security.Cryptography;
using System.Text;

namespace LicenseManagerApiTester;

/// <summary>
/// Gera um hardware_id no formato "HostName_Hash", onde o hash é SHA256
/// da concatenação ProcessorId + MotherboardSerial + DiskDriveSerial,
/// tornando o ID resiliente à clonagem (mudança de um componente altera o hash).
/// </summary>
public static class HardwareId
{
    /// <summary>Retorna o hardware_id no formato HostName_Hash (hash em hex minúsculo, 64 caracteres).</summary>
    public static string GetHardwareId()
    {
        var hostName = Environment.MachineName ?? "PC";
        var hash = GetFingerprint();
        return $"{hostName}_{hash}";
    }

    /// <summary>Retorna o hash SHA256 (hex minúsculo) dos componentes de hardware.</summary>
    public static string GetFingerprint()
    {
        var rawData = GetProcessorId() + GetMotherboardSerial() + GetDiskDriveSerial();
        using var sha256 = SHA256.Create();
        var bytes = sha256.ComputeHash(Encoding.UTF8.GetBytes(rawData));
        return BitConverter.ToString(bytes).Replace("-", "").ToLowerInvariant();
    }

    private static string GetProcessorId()
    {
        try
        {
            using var searcher = new ManagementObjectSearcher("Select ProcessorId From Win32_Processor");
            foreach (var mo in searcher.Get())
            {
                var id = mo["ProcessorId"]?.ToString();
                if (!string.IsNullOrWhiteSpace(id)) return id;
            }
        }
        catch { /* WMI não disponível ou acesso negado */ }
        return "CPU-UNKNOWN";
    }

    private static string GetMotherboardSerial()
    {
        try
        {
            using var searcher = new ManagementObjectSearcher("Select SerialNumber From Win32_BaseBoard");
            foreach (var mo in searcher.Get())
            {
                var id = mo["SerialNumber"]?.ToString();
                if (!string.IsNullOrWhiteSpace(id)) return id;
            }
        }
        catch { /* WMI não disponível ou acesso negado */ }
        return "MB-UNKNOWN";
    }

    private static string GetDiskDriveSerial()
    {
        try
        {
            using var searcher = new ManagementObjectSearcher("SELECT SerialNumber FROM Win32_PhysicalMedia");
            foreach (var mo in searcher.Get())
            {
                var id = mo["SerialNumber"]?.ToString()?.Trim();
                if (!string.IsNullOrWhiteSpace(id)) return id;
            }
        }
        catch { /* WMI não disponível ou acesso negado */ }
        return "DISK-UNKNOWN";
    }
}
